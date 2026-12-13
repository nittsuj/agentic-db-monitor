<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class PaginationViewTest extends TestCase
{
    private function render(int $total, int $currentPage): string
    {
        $paginator = new LengthAwarePaginator(
            range(1, min(15, $total)),
            total: $total,
            perPage: 15,
            currentPage: $currentPage,
            options: ['path' => '/x'],
        );

        return view('partials.pagination', ['paginator' => $paginator])->render();
    }

    public function test_a_middle_page_links_both_ways(): void
    {
        $html = $this->render(total: 40, currentPage: 2);

        $this->assertStringContainsString('Halaman 2 dari 3', $html);
        $this->assertStringContainsString('40 hasil', $html);
        $this->assertStringContainsString('/x?page=1', $html);
        $this->assertStringContainsString('/x?page=3', $html);
        $this->assertStringContainsString('rel="prev"', $html);
        $this->assertStringContainsString('rel="next"', $html);
    }

    public function test_the_first_page_has_no_previous_link(): void
    {
        $html = $this->render(total: 40, currentPage: 1);

        $this->assertStringContainsString('Halaman 1 dari 3', $html);
        $this->assertStringNotContainsString('rel="prev"', $html);
        $this->assertStringContainsString('rel="next"', $html);
    }

    public function test_the_last_page_has_no_next_link(): void
    {
        $html = $this->render(total: 40, currentPage: 3);

        $this->assertStringContainsString('rel="prev"', $html);
        $this->assertStringNotContainsString('rel="next"', $html);
    }

    public function test_a_single_page_renders_nothing(): void
    {
        $this->assertSame('', trim($this->render(total: 5, currentPage: 1)));
    }
}
