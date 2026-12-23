tasks = {
  "check" = {
    command = [
      "bash",
      ".config/quality/record.sh",
      "check.log",
      "moon",
      "--concurrency",
      "1",
      "exec",
      "--on-failure",
      "continue",
      "code-check",
      "license-check",
      "verify",
      "security-check",
    ]
    options = {
      cache = false
    }
  }
}
