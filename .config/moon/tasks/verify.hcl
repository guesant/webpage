tasks = {
  "verify" = {
    script = "true"
    deps = [
      "unified:verify-format",
      "unified:verify-integration",
      "unified:verify-provision",
    ]
    options = {
      cache             = false
      runDepsInParallel = false
    }
  }
  "verify-format" = {
    command = ["bash", ".config/shell/quality-test-format.sh"]
    options = {
      cache = false
    }
  }
  "verify-integration" = {
    command = ["bash", ".config/shell/quality-test-integration.sh"]
    options = {
      cache = false
    }
  }
  "verify-provision" = {
    command = ["bash", ".config/shell/quality-test-provision.sh"]
    options = {
      cache = false
    }
  }
}
