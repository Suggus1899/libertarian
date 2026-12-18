# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Source of truth

This project's stack, commands, architecture, and conventions live in [AGENTS.md](AGENTS.md) — read it before making changes. It is kept up to date manually and is imported below so it's always in context.

@AGENTS.md

## Claude Code specific notes

- `AGENTS.md` and this `CLAUDE.md` file are intentionally **never committed** to git going forward, even though `AGENTS.md` is already tracked from an earlier commit. Keep both updated locally, but don't `git add`/commit further changes to them unless the user explicitly asks.
- Commit messages for this repo are written in **Spanish** (`fix: evitar crash en...`), which is an exception to the English-commit convention used in the rest of this user's projects.
- After every `git commit` the user wants an immediate `git push` — don't wait to be asked.
- No test framework is configured (`package.json` has no `test` script) — don't add one unless asked. Minimum verification before considering a change done: `pnpm lint` and `pnpm build`.
