# Assignment submission checklist

Use this checklist with the course's actual LMS instructions. The repository is private; confirm the instructor has access before submitting its URL.

## Repository and evidence

- [x] Working implementation and feature-branch history.
- [x] Agent instruction files (AGENTS.md and CLAUDE.md).
- [x] Reconciled PRD and data-model design.
- [x] Current ERD including billing and durable cleanup.
- [x] OpenSpec proposals, designs, tasks and archived feature history.
- [x] Documented use of skills, MCP, OpenSpec and parallel Git worktrees.
- [x] README with installation, implemented scope and outstanding limitations.
- [x] Final full regression checks and quality gate on the implementation branch (529 tests; PR #12 CI and SonarCloud passed).
- [x] Confirm final implementation branch merged into main (PR #12). Check local working tree after pulling documentation updates.
- [x] Verify real Stripe sandbox payment flow: Checkout, paid test invoice, Customer Portal, HTTP 200 webhook and local Pro activation (2026-12-04). Detailed cancellation/downgrade evidence not recorded.
- [x] Capture screenshots or a 2–5 minute demonstration recording (owner reported recording complete; additional screenshots show sandbox portal and active local Pro plan).
- [ ] Review and submit a personal 200–300 word reflection in PDF or DOCX.
- [ ] Grant repository access to the instructor's verified GitHub account.
- [ ] Upload required evidence and submit through LMS.

## Suggested demonstration (approximately four minutes)

| Time      | Demonstration                                                                                                                                        |
| --------- | ---------------------------------------------------------------------------------------------------------------------------------------------------- |
| 0:00–0:25 | Explain the business problem, architecture and account dashboard.                                                                                    |
| 0:25–0:55 | Create or select a disposable Space; configure theme, rating and one custom field.                                                                   |
| 0:55–1:30 | Copy the public collection URL, open in a private browser window and submit a fictional testimonial with optional consent.                           |
| 1:30–2:05 | Return to the inbox, favourite and select the submission for Wall of Love, then demonstrate hide/show.                                               |
| 2:05–2:40 | Open the public Wall of Love and customize an embeddable widget; preview it and show a copied snippet in an external test page.                      |
| 2:40–3:10 | Show date filters, analytics, billing usage and Free/Pro comparison; demonstrate verified sandbox activation or explain the credential prerequisite. |
| 3:10–3:35 | Show archive and restoration on disposable data; do not purge valuable data.                                                                         |
| 3:35–4:00 | Show OpenSpec history, ERD, feature branches and passing quality checks. Explain any remaining external verification.                                |

Use fictional names and email addresses for demonstration. Hide credentials, private tokens and unnecessary personal information. Record only actual features and test results. Do not describe mocked payment tests as completed transactions.

## Submission

Repository: https://github.com/Rizwanzaman70/testimonials

Attach the actual reflection and demonstration evidence required by the LMS. Verify access and the final files before submission. Keep the reflection personal, accurately describing what you did, what went wrong, how you corrected it and what you would change.
