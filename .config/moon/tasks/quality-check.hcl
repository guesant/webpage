tasks = {
  "quality-check" = {
    script = "true"
    deps = [
      "unified:quality-required",
      "unified:verify",
    ]
    options = {
      cache = false
    }
  }
  "quality-required" = {
    script = "true"
    deps = [
      "unified:infrastructure-code-check",
      "unified:license-check",
      "unified:yii-lint-check",
      "unified:yii-format-check",
      "unified:i18n-check",
    ]
    options = {
      runInCI = "always"
      cache   = false
    }
  }
  "infrastructure-code-check" = {
    script = "bash .config/quality/record.sh check.log bash .config/quality/code.sh code:check --without-php --skip-renovate"
    options = {
      cache = false
    }
  }
  "php-version-check" = {
    script = "source .config/container/php.sh && cd src && check_php_dependencies"
    options = {
      cache = false
    }
  }
  "yii-install-dependencies" = {
    script = "source .config/container/php.sh && cd src && install_php_dependencies"
    options = {
      cache    = false
      priority = "high"
    }
  }
  "yii-lint-check" = {
    script = "bash .config/tasks/yii-lint.sh --use-installed"
    deps = [
      "unified:yii-install-dependencies",
    ]
    options = {
      cache = false
    }
  }
  "yii-format-check" = {
    script = "bash .config/tasks/yii-format.sh check --use-installed"
    deps = [
      "unified:yii-install-dependencies",
    ]
    options = {
      cache = false
    }
  }
}
