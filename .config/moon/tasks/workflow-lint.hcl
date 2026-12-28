tasks = {
  "validate-renovate" = {
    script = "bash .config/github/workflow-lint.sh --renovate-only"
    env = {
      VERIFICATION_RUNTIME = "$CI_RUNTIME"
    }
    inputs = [
      "@group(verification-runtime)",
      ".github/renovate.json",
    ]
    options = {
      cache    = true
      priority = "high"
    }
  }
  "workflow-lint" = {
    script = "bash .config/github/workflow-lint.sh"
    options = {
      cache = false
    }
  }
}
