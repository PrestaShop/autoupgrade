# Agents: autoupgrade

All agents working in this repository read **[`.ai/CONTEXT.md`](./.ai/CONTEXT.md)** before proposing or
generating code. It is the single source of truth for the module's layers and for the conventions of the
core upgrade scripts (`upgrade/sql/`, `upgrade/php/`).

This file exists so that any agent framework looking for an `AGENTS.md` entry point gets pointed at the same
context every other tool uses.
