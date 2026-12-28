tasks = {
  "ci-test" = {
    command = ["bash", ".config/tasks/yii-test.sh", "--use-installed"]
    deps = [
      "unified:yii-install-dependencies",
      "unified:quality-required",
      "unified:security-check",
      "unified:verify-dependencies",
      "unified:verify-integration",
    ]
    options = {
      cache   = false
      runInCI = "always"
    }
  }
  "test" = {
    command = ["bash", ".config/tasks/yii-test.sh"]
    options = {
      cache = false
    }
  }
}
