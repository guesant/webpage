tasks = {
  "run" = {
    script = "bash .config/container/compose.sh up --build --wait && printf 'Yii3: http://localhost:8080\\n'"
    deps   = ["unified:yii-install-dependencies"]
    options = {
      cache = false
    }
  }
  "stop" = {
    script = "bash .config/container/compose.sh down"
    options = {
      cache = false
    }
  }
}
