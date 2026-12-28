<!--
SPDX-FileCopyrightText: 2026 Gabriel R. Antunes
SPDX-License-Identifier: GPL-3.0-or-later
-->

# Lima provisioning

Trace startup through tatu and `.config/lima/host.sh`. Compare the guest
template, provisioning scripts and probes. An existing VM can mask a missing
bootstrap step. Check fresh provisioning and reuse when changing initialization,
preserving the checkout-only mount and guest privilege boundary.

Compare bootstrap pins in `.config/lima/toolchain.env` with CI setup before
changing shared tools. Verify downloads before execution and exercise a guest
task after provisioning.
