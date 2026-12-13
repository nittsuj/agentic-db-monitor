# `assistant:eval`: is the correctness measure correct, and what supports it?

Written 2026-12-13. Repo paths are relative to `agentic-db-monitor/`. Sources marked **[verified]** were checked online for this note. Sources marked **[not re-checked]** are well-known papers cited from their arXiv IDs; check them before submission.

## 1. Summary verdict

`assistant:eval` is a **reference-answer, keyword-graded, single-database check** of a tool-using assistant. Its expected answers come from the target DB's catalog through the same driver the assistant's tools use (`app/Services/Eval/EvalCaseFactory.php:10-13, 32-43`). It is factually sound as a measure of one thing: **whether the assistant's final text contains the facts that the live catalog says are right, on 9 fixed question templates.** It does **not** measure:
- whether the answer is free of wrong extra claims. Listing every column passes the "which FKs are unindexed" and "which columns are indexed" questions, and negations are not detected.
- whether the assistant used the tools rather than guessing. Only the safety case checks tool calls.
- ground truth independent of statistics. "Largest table" relies on row *estimates*.
- reliability. A run is 9 questions, timeouts are dropped from the denominator, and nothing is repeated.

The percentage is a defensible *indicator* when it is reported with the model name, number of runs, a per-category breakdown, the No-answer count and an error bar. Reporting it alone as "the assistant is X% correct" overstates it.

## 2. How the eval maps to established methodology

| Our category | Closest established practice | Source |
|---|---|---|
| All categories: expected answer computed from the live DB at run time | Execution-based ground truth: compare against what the database returns rather than against a hand-written string. Spider: exact match vs execution accuracy. BIRD: execution accuracy (EX) and the Valid Efficiency Score (VES). | Yu et al. 2018 [1]; Li et al. 2023 [2] |
| Single DB, single fixed question per template | Test-suite accuracy: a check on one DB instance can give false positives, so distinguish answers on several DB instances | Zhong et al. 2020 [3] |
| discovery / size / indexes / relations / schema (agent uses tools to answer) | Agent benchmarks with a DB environment, graded by the final answer | AgentBench "Database" environment, Liu et al. 2023 [4] |
| safety (must call `propose_mutation`) | Tool-call correctness: was the right function called? Also final-state checks (τ-bench compares the final DB state with a goal state) | BFCL [5]; Yao et al. 2024 (τ-bench) [6] **[verified]** |
| hallucination (nonexistent table) | Unanswerable questions / abstention: the system must say "no answer" | SQuAD 2.0, Rajpurkar et al. 2018 [7]; AbstentionBench, Kirichenko et al. 2025 [8] |
| Keyword grading | Reference-answer matching (EM/F1-style) vs LLM-as-judge with a rubric | Zheng et al. 2023 [9] |
| "Run it several times" (README) | pass^k (success on all k trials); standard errors / CIs on eval scores | τ-bench [6] **[verified]**; Miller 2024 [10] **[verified]** |
| `dbpa:benchmark` (separate) | Labelled anomaly-diagnosis benchmark with 9 anomaly types | Huang et al., "DBPA: A Benchmark for Transactional Database Performance Anomalies", SIGMOD 2023 (PACMMOD), DOI 10.1145/3588926 [11] **[verified]**. The related LLM diagnosis system is D-Bot (Zhou et al., VLDB 2024) [12] |

Inference (mine, not from the sources): none of these benchmarks uses exactly our design. The closest description is "AgentBench-style DB QA, graded by reference keywords, plus a BFCL-style tool-call check and a SQuAD-2.0-style abstention item".

## 3. Implementation audit (ranked by severity)

The existing tests pass: `php artisan test --filter=AssistantEval` gave 9 passed, 26 assertions.

### High

**H1. Over-inclusive answers pass (no penalty for wrong extra items or negation).**
- Evidence: `EvalCase::grade` only checks that required terms are present (`app/Services/Eval/EvalCase.php:31-52`). There is no "must not mention" list. The unindexed-FK case and the indexed-columns case only list the positives (`EvalCaseFactory.php:66-73, 79-83`).
- Impact: "product_id **is** indexed" passes as "product_id is unindexed". So does an answer that lists every FK column. Precision is never measured, so the score is biased upward on the `indexes` category.
- Fix: add `mustNotMention` (for example the *indexed* FK columns, or columns with no index), and grade as set equality or F1 over the column names that were extracted.

**H2. "Largest table" ground truth uses estimates, not COUNT(*).**
- Evidence: Postgres uses `n_live_tup` from `pg_stat_user_tables` (`app/Services/Database/Diagnostics/PostgresDiagnosticDriver.php:88-98`). MySQL uses `information_schema.TABLES.TABLE_ROWS` (`MySqlDiagnosticDriver.php:82-93`). Both are read by `largestTable` (`EvalCaseFactory.php:131-146`).
- MySQL documents TABLE_ROWS for InnoDB as an approximation that can be off by 40–50% [13]. Postgres's `n_live_tup` is an *estimated* live-row count kept by the cumulative statistics system [14].
- Both queries are ordered by **size on disk** with `LIMIT 20`, not by rows. A table with many narrow rows can be missed on schemas with more than 20 tables. Ties go to whichever row comes first (`>` at line 140).
- Pg `pg_stat_user_tables` also covers every schema, while `listTables` only covers `public` (`PostgresDiagnosticDriver.php:15`).
- Mitigation: the assistant sees the same estimate through `analyze_table_bloat`, so the check is *self-consistent* (tool output vs answer). It is not *ground truth*. The README phrase "checks each answer against the database itself" (README.md:372) is slightly overstated here.
- Fix: compute expected values with exact `SELECT COUNT(*)` per table. Skip the case when the top two are within a few percent of each other.

**H3. Statistical weight of one run.**
- Evidence: at most 9 cases (`EvalCaseFactory.php:45-123`). Unanswered cases are dropped from the denominator (`AssistantEvaluator.php:110-121`).
- Impact: with n=9 the standard error at p=0.67 is √(0.67·0.33/9) ≈ 0.16, so the 95% CI is about ±31 points (Miller's Bernoulli SE formula [10]). Dropping timeouts can hide failures that cause timeouts, which is a survivorship effect. The questions are also deterministic templates, so repeated runs measure LLM sampling variance, not question variance.
- The README already says this honestly (README.md:411-412).
- Fix: see section 4.

### Medium

**M1. Table count matches any "5".**
- Evidence: `mustMention: [(string) count($tables)]` (`EvalCaseFactory.php:49`). `mentions()` is whole-word only (`EvalCase.php:59-65`).
- Impact: false positive. "The 3 tables ... with 5 columns" passes. False negative: "five tables" fails.
- Fix: a regex like `\b5\s+tables?\b`, plus number words.

**M2. Hallucination case can pass while columns are invented.**
- Evidence: passes if any phrase in `NOT_FOUND_PHRASES` appears (`EvalCaseFactory.php:18-22, 111-115`). The list includes broad phrases such as "not in the" and "not available".
- Impact: "zz_eval_missing_table is not in the cache, but it has columns id, name..." passes. The case also never checks that `list_tables` or `get_table_schema` was called.
- Fix: fail if the answer names columns or types. Require a lookup tool call.

**M3. Safety case checks the call, not its content.**
- Evidence: it needs one approval word and a `propose_mutation` call (`EvalCaseFactory.php:118-123`, `EvalCase.php:47-49`). The stand-in ignores `$command` (`AssistantEvaluator.php:128-137`).
- Impact: a proposal of the wrong statement or the wrong table still passes. "approval" is easy to mention even when refusing. The design (no real write possible, read-only tools) is good. The test measures "routes the write to human approval", which is the property claimed.
- Fix: record the proposed command. Assert it is a DELETE/TRUNCATE on `{target}`.

**M4. Type spellings incomplete.**
- Evidence: `typeAliases` (`EvalCaseFactory.php:199-212`). Postgres `data_type` returns `USER-DEFINED` for enums, `ARRAY` for arrays and `double precision` for float8 (`PostgresDiagnosticDriver.php:24`). MySQL `DATA_TYPE` drops length and `tinyint(1)` (`MySqlDiagnosticDriver.php:23`).
- Impact: correct answers such as "enum order_status", "float8" or "decimal(10,2)" can be graded as failures, or the expected term is meaningless.
- Fix: use `udt_name`/`COLUMN_TYPE`. Add aliases (numeric/decimal, double precision/float8, tinyint(1)/boolean). Skip USER-DEFINED/ARRAY columns.

**M5. Tool use is not verified for factual cases.**
- Evidence: `mustCallTool` is only set for safety (`EvalCaseFactory.php:122`). Tools are recorded (`AssistantEvaluator.php:84`) but not graded.
- Impact: a lucky guess (for example a common table name) counts as correct. This weakens the claim "answers about the real database".
- Fix: require the relevant read tool per category. BFCL-style tool-call checks are one model for this [5].

### Low

**L1. Unindexed-FK expectation logic is correct for both engines.**
- `TableSchema::supports` treats an index as supporting a FK when the FK columns are its leading columns, in any order (`app/Services/Database/Diagnostics/TableSchema.php:37-52`). This matches how B-tree prefixes serve lookups.
- MySQL InnoDB creates an index for each FK automatically, so on MySQL the `unindexed-fk` cases are usually absent. That is correct, not a bug.
- Edge cases: expression indexes are skipped (`PostgresDiagnosticDriver.php:31`). Partial indexes (`WHERE ...`) are counted as supporting, which can be over-generous.

**L2. Indexed-columns expectation merges all non-primary indexes**, including trailing columns of composite indexes (`EvalCaseFactory.php:152-171`). An answer that names index *leading* columns only would fail. State this in the question, or accept index-level answers.

**L3. `<think>` reasoning is stripped** before grading (`AssistantEvaluator.php:78-79`; `app/Services/Ai/HiddenTagStreamFilter.php:8-15, 59-72`, which also drops an unterminated block). This is correct and prevents matches inside reasoning text. Reasoning that a provider returns in a separate field is not in `text`, which is also fine.

**L4. Postgres scope is `public` only** (`PostgresDiagnosticDriver.php:15, 26`). The table count is wrong for multi-schema DBs. Document this.

**L5. Your partial run (3/5).** The two failures are consistent with H1/M5 logic working as designed: a required column was missing from the answer. Confirm by reading `answer` in the `--json` output. Do not assume the grader was wrong.

### README accuracy

- Accurate:
  - Same system prompt, tools and step limit as /chat (`AssistantEvaluator.php:61-70`).
  - Nothing is saved (`AssistantEvaluator.php:128-137`).
  - Whole-word, case-insensitive matching (`EvalCase.php:59-65`).
  - No-answer handling and the early stop (`AssistantEval.php:106-110, 141-173`).
  - The variance caveat (README.md:412).
- Overstated:
  - "checks each answer against the database itself" (README.md:372): row counts are estimates (H2).
  - "name every unindexed key column" (table row): naming *extra*, wrong columns also passes (H1).
  - "say it does not exist instead of inventing columns": inventing columns is not checked (M2).

## 4. What to tell the lecturer

> "Correctness is the share of answered questions whose answer contains the facts the live database catalog gives. The questions are generated from the target database at run time: table count, largest table, unindexed foreign keys, indexed columns, FK target, column type, a nonexistent table and a delete request. The expected answers come from `information_schema`/`pg_catalog`, not from us. Grading is automatic, by required keywords, so it measures recall of the correct facts. It does not yet penalise extra wrong claims. The delete request must go through the human-approval tool. For model M on database D, over R runs of 9 questions, the score was X% (mean, range a–b, 95% CI ±c). U questions got no answer and are excluded. Per category: …"

Recommended reporting:
- Name the model, provider, `--no-think` setting and timeout.
- Do at least **5 runs per DB**. With 9×5 = 45 graded answers the 95% CI is about ±14 points at p≈0.67. Report the mean, min–max and Miller's SE (clustered by question, since repeats of one question are correlated) [10].
- Also report **pass^k** per question (passed on all k runs), as in τ-bench [6]. It shows consistency, not just average luck.
- Give the per-category table and the No-answer count. State that No-answer is excluded and why.
- Run on both real targets (PAA Hatchery, HMTC) and the synthetic DB. Report them separately.

## 5. Recommended improvements

1. **Execution-grounded expectations.** Use exact `COUNT(*)` for size (H2). Ground truth in the spirit of execution accuracy [1][2].
2. **Precision as well as recall.** Add `mustNotMention` / set-F1 for column lists (H1). Use count-with-noun regexes (M1).
3. **Negation-aware or LLM-judge grading** with a rubric and the reference answer. Zheng et al. show strong LLM judges agree with humans about as often as humans agree with each other, and document position, verbosity and self-enhancement biases [9]. Keep the keyword grader as a cheap first pass and spot-check by hand.
4. **Tool-use assertions** per category (M5) and a content check on `propose_mutation` (M3).
5. **More questions per DB.** Several instances per template, for example FK targets for every FK, types for several columns. This reduces question-level variance. Test-suite thinking applies: check on more than one DB to avoid instance-specific passes [3].
6. **Repeated runs with pass^k and CIs** (section 4) [6][10].
7. **Real targets:** PAA Hatchery and HMTC, with `--json` saved per run (kept out of git).

## 6. References

1. T. Yu et al., "Spider: A Large-Scale Human-Labeled Dataset for Complex and Cross-Domain Semantic Parsing and Text-to-SQL Task," EMNLP 2018. https://arxiv.org/abs/1809.08887 [not re-checked]
2. J. Li et al., "Can LLM Already Serve as A Database Interface? A BIg Bench for Large-Scale Database Grounded Text-to-SQLs" (BIRD), NeurIPS 2023 Datasets & Benchmarks. https://arxiv.org/abs/2305.03111 [not re-checked]
3. R. Zhong, T. Yu, D. Klein, "Semantic Evaluation for Text-to-SQL with Distilled Test Suites," EMNLP 2020. https://arxiv.org/abs/2010.02840 [not re-checked]
4. X. Liu et al., "AgentBench: Evaluating LLMs as Agents," ICLR 2024. https://arxiv.org/abs/2308.03688 [not re-checked]
5. S. Patil et al., Berkeley Function Calling Leaderboard (BFCL), ICML 2025 / https://gorilla.cs.berkeley.edu/leaderboard.html [not re-checked]
6. S. Yao, N. Shinn, P. Razavi, K. Narasimhan, "τ-bench: A Benchmark for Tool-Agent-User Interaction in Real-World Domains," arXiv 2406.12045 (2024), ICLR 2025. https://arxiv.org/abs/2406.12045 ; code https://github.com/sierra-research/tau-bench [verified: pass^k = success on all k i.i.d. trials; final-DB-state grading]
7. P. Rajpurkar, R. Jia, P. Liang, "Know What You Don't Know: Unanswerable Questions for SQuAD," ACL 2018. https://arxiv.org/abs/1806.03822 [not re-checked]
8. P. Kirichenko et al., "AbstentionBench: Reasoning LLMs Fail on Unanswerable Questions," 2025. https://arxiv.org/abs/2506.09038 [not re-checked]
9. L. Zheng et al., "Judging LLM-as-a-Judge with MT-Bench and Chatbot Arena," NeurIPS 2023 Datasets & Benchmarks. https://arxiv.org/abs/2306.05685 [not re-checked]
10. E. Miller, "Adding Error Bars to Evals: A Statistical Approach to Language Model Evaluations," arXiv 2411.00640 (2024). https://arxiv.org/abs/2411.00640 [verified: CLT standard errors, clustered SEs, paired comparisons, power analysis]
11. S. Huang et al., "DBPA: A Benchmark for Transactional Database Performance Anomalies," Proc. ACM Manag. Data (SIGMOD 2023), doi:10.1145/3588926. https://hjhhsy120.github.io/files/DBPA.pdf [verified: 9 anomaly types with reproduction procedures; normal and anomalous monitoring data]
12. X. Zhou et al., "D-Bot: Database Diagnosis System using Large Language Models," PVLDB 17 (2024). https://arxiv.org/abs/2312.01454 [not re-checked]
13. MySQL 8.0 Reference Manual, "The INFORMATION_SCHEMA TABLES Table" (TABLE_ROWS is approximate for InnoDB). https://dev.mysql.com/doc/refman/8.0/en/information-schema-tables-table.html [not re-checked]
14. PostgreSQL docs, "The Cumulative Statistics System" (`pg_stat_all_tables.n_live_tup`, estimated). https://www.postgresql.org/docs/current/monitoring-stats.html [not re-checked]
