tasks = {
  "i18n-pseudo" = {
    script = "source .config/container/php.sh && cd src && run_php_container php tools/i18n-pseudolocalize.php"
    deps = [
      "unified:yii-install-dependencies",
    ]
    options = {
      cache = false
    }
  }
  "i18n-check" = {
    script = "source .config/container/php.sh && cd src && run_php_container php tools/i18n-check.php"
    deps = [
      "unified:yii-install-dependencies",
    ]
    options = {
      cache = false
    }
  }
}
