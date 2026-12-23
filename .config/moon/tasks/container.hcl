tasks = {
  "compose" = {
    command = ["bash", ".config/container/compose.sh"]
    options = {
      cache = false
    }
  }
  "app-shell" = {
    command = ["bash", ".config/container/compose.sh", "exec", "app", "bash"]
    options = {
      cache       = false
      interactive = true
    }
  }
  "yii" = {
    command = ["bash", ".config/container/compose.sh", "run", "--rm", "app", "php", "yii"]
    options = {
      cache = false
    }
  }
  "php" = {
    command = ["bash", "-ec", "source .config/container/php.sh; cd src; run_php_container php \"$@\"", "php"]
    options = {
      cache = false
      shell = false
    }
  }
  "composer" = {
    command = ["bash", "-ec", "source .config/container/php.sh; cd src; run_composer \"$@\"", "composer"]
    options = {
      cache = false
      shell = false
    }
  }
  "image-build" = {
    command = ["bash", "-ec", "source .config/lima/toolchain.env; cd src; [[ -n $1 ]] || set -- app:latest; exec sudo -n \"$CONTAINER_RUNTIME\" build --file container/Containerfile --target prod --pull --tag \"$1\" .", "image-build"]
    options = {
      cache   = false
      runInCI = false
      shell   = false
    }
  }
  "image-push" = {
    command = ["bash", "-ec", "source .config/lima/toolchain.env; [[ -n $1 ]] || set -- app:latest; exec sudo -n \"$CONTAINER_RUNTIME\" push \"$1\"", "image-push"]
    options = {
      cache   = false
      runInCI = false
      shell   = false
    }
  }
}
