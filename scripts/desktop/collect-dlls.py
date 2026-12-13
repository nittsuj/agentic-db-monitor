"""Copy the DLLs a Windows executable needs that Windows itself doesn't provide.

static-php-cli links pdo_pgsql on Windows against EnterpriseDB's libpq.lib,
which is an import library: php.exe then loads libpq.dll at runtime, and
libpq.dll pulls in further DLLs (OpenSSL, libintl, ...). Machines without
PostgreSQL installed have none of them, so PHP exits with 0xC0000135.
libpq.dll and OpenSSL also need VCRUNTIME140.dll, which only comes with the
Visual C++ redistributable, so pass its CRT folder as a search dir as well.

Usage: python collect-dlls.py <exe> <out-dir> <search-dir> [<search-dir> ...]

Walks the import tables of <exe> and of every DLL it finds in the search dirs
(earlier dirs win), copies each of those into <out-dir>, and leaves the rest
(Windows' own DLLs) to Windows.
"""

import shutil
import struct
import sys
from pathlib import Path


def imports(path: Path) -> list[str]:
    data = path.read_bytes()
    pe = struct.unpack_from("<I", data, 0x3C)[0]
    sections = struct.unpack_from("<H", data, pe + 6)[0]
    optional_size = struct.unpack_from("<H", data, pe + 20)[0]
    optional = pe + 24
    pe32_plus = struct.unpack_from("<H", data, optional)[0] == 0x20B
    directories = optional + (112 if pe32_plus else 96)
    table = [
        struct.unpack_from("<8sIIII", data, optional + optional_size + i * 40)
        for i in range(sections)
    ]

    def offset(rva: int) -> int | None:
        for _, vsize, vaddr, rsize, raddr in table:
            if vaddr <= rva < vaddr + max(vsize, rsize):
                return rva - vaddr + raddr
        return None

    def name(rva: int) -> str:
        start = offset(rva)
        return data[start : data.index(b"\0", start)].decode()

    names = []
    # (directory index, descriptor size, offset of the name RVA): imports, delay imports.
    for index, size, name_field in ((1, 20, 12), (13, 32, 4)):
        rva = struct.unpack_from("<I", data, directories + index * 8)[0]
        entry = offset(rva) if rva else None
        while entry is not None:
            name_rva = struct.unpack_from("<I", data, entry + name_field)[0]
            if not name_rva:
                break
            names.append(name(name_rva))
            entry += size
    return names


def main() -> None:
    exe, out = Path(sys.argv[1]), Path(sys.argv[2])
    available: dict[str, Path] = {}
    for search in map(Path, sys.argv[3:]):
        for dll in search.rglob("*.dll"):
            available.setdefault(dll.name.lower(), dll)
    out.mkdir(parents=True, exist_ok=True)

    seen: set[str] = set()
    pending = [exe]
    while pending:
        for dll in imports(pending.pop()):
            key = dll.lower()
            if key in seen or key not in available:
                continue
            seen.add(key)
            shutil.copy2(available[key], out / available[key].name)
            print(f"bundled {available[key].name}")
            pending.append(available[key])

    if not seen:
        print("no extra DLLs needed")


if __name__ == "__main__":
    main()
