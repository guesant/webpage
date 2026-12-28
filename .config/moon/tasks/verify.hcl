fileGroups = {
  "verification-runtime" = [
    ".config/moon/**/*.hcl",
    ".config/github/**/*",
    ".config/mise/config.toml",
    ".config/mise/mise.lock",
    ".config/lima/toolchain.env",
    ".config/lima/provision/mise.sh",
    ".config/tasks/moon.sh",
    ".github/actions/**/*",
    ".github/workflows/ci.yml",
    ".gitattributes*",
    ".gitignore",
    "tatu",
  ]
}

tasks = {
  "verify" = {
    script = "true"
    deps = [
      "unified:verify-dependencies",
      "unified:verify-ci",
      "unified:verify-policy",
      "unified:verify-format",
      "unified:verify-integration",
      "unified:verify-provision",
    ]
    options = {
      cache             = false
      runDepsInParallel = false
    }
  }
  "verify-dependencies" = {
    command = [
      "python",
      "-B",
      ".config/quality/php_version_integration_test.py",
    ]
    options = {
      cache   = false
      runInCI = "always"
    }
  }
  "verify-ci" = {
    command = ["python", "-B", ".config/github/ci_test.py"]
    env = {
      VERIFICATION_RUNTIME = "$CI_RUNTIME"
    }
    inputs = [
      "@group(verification-runtime)",
      ".config/shell/quality-test-provision.sh",
    ]
    options = {
      cache = true
    }
  }
  "verify-policy" = {
    script = "python -B .config/quality/dependency_regression_test.py && python -B .config/quality/php_version_test.py"
    env = {
      VERIFICATION_RUNTIME = "$CI_RUNTIME"
    }
    inputs = [
      "@group(verification-runtime)",
      ".config/quality/dependency_regression*.py",
      ".config/quality/php_version*.py",
      ".github/renovate.json",
      "src/composer.json",
      "src/composer.lock",
      "src/container/Containerfile",
      "src/rector.php",
      "src/psalm.xml",
    ]
    options = {
      cache = true
    }
  }
  "verify-format" = {
    command = ["bash", ".config/shell/quality-test-format.sh"]
    env = {
      VERIFICATION_RUNTIME = "$CI_RUNTIME"
    }
    inputs = [
      "@group(verification-runtime)",
      ".config/shell/quality-test-format.sh",
      ".config/quality/code.sh",
      ".config/quality/format-text.py",
      ".config/quality/metadata.py",
      ".config/quality/ruff.toml",
      ".config/quality/check-yaml-spacing.py*",
      ".config/mise/locks/**/*",
      ".editorconfig",
      ".prettier*",
      ".config/quality/.prettier*",
      ".taplo*",
      "taplo.toml*",
      "package.json*",
    ]
    options = {
      cache = true
    }
  }
  "verify-integration" = {
    command = ["bash", ".config/shell/quality-test-integration.sh"]
    options = {
      cache   = false
      runInCI = "always"
    }
  }
  "verify-provision" = {
    command = ["bash", ".config/shell/quality-test-provision.sh"]
    env = {
      VERIFICATION_RUNTIME = "$CI_RUNTIME"
    }
    inputs = [
      "@group(verification-runtime)",
      ".config/shell/quality-test-provision.sh",
    ]
    options = {
      cache = true
    }
  }
}
