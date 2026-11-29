# Instructions for coding agents (Codex and others)

Read and follow `CLAUDE.md` in this folder. It is the single source of instructions for this repository: release rules, layout, data format, testing with `bin/test-site.sh`, and writing style. If anything here and `CLAUDE.md` ever disagree, `CLAUDE.md` wins.

The two rules that matter most:

1. **Never commit or push to `main`.** Create a new branch (for example `codex/short-description`), push it, and open a pull request. Dilin merges it when he approves. A merge to `main` goes live on every EFY site within hours.
2. **Never commit event data** (speaker bios, phone numbers, emails, real agenda JSON). The repository is public.
