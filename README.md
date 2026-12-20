# CodeCom

CodeCom runs team coding competitions. The participant portal handles registration, exams, standings, support requests, and attendance-gated certificates. The Admin workspace manages the event, and the Volunteer workspace gives organizers assigned access and their own certificates.

## Documentation

| Start here | What it covers |
| --- | --- |
| [Participant and volunteer guide](docs/user-guide.md) | Registration, sign-in, exam workflow, results, support, and certificates |
| [Administrator guide](docs/admin-guide.md) | Setting up and operating a competition from registration through certificate distribution |
| [Installation and operations](docs/operations.md) | PHP, Apache, database baseline and migrations, judge setup, deployment, and troubleshooting |
| [Developer reference](docs/developer-reference.md) | Architecture, source layout, database ownership, browser endpoint contracts, and verification |
| [OnlineCompiler.io setup](ONLINECOMPILER-JUDGE.md) | Hosted judge configuration and CLI verification |

For an existing installation, read [Installation and operations](docs/operations.md) before deploying. A new installation needs a compatible base schema before running the incremental migrations.

## License and contributions

CodeCom is source-available under the [CodeCom license](LICENSE). Anyone may use and host CodeCom for non-commercial activities, including non-commercial coding competitions, and anyone may contribute. The license prohibits selling CodeCom, using it for commercial purposes, or offering it as a paid hosted service. The terms preserve rights already granted under [Apache License 2.0](LICENSE-APACHE-2.0). See the [contribution guide](CONTRIBUTING.md) for how to submit changes.
