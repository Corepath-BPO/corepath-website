---
paths:
  - docker-compose.yml
  - bin/deploy.sh
---

# Deployment

## Two web services so deploys never 502
`web` (127.0.0.1:8080) and `web-standby` (127.0.0.1:8090) are identical and both sit in the VPS nginx's upstream for corepathbpo.com. bin/deploy.sh recreates them one at a time and waits for each to be healthy before touching the next. With a single `web`, every deploy left nothing on the port for ~1s and nginx returned 502. Don't merge them back into one service, don't recreate both in one `compose up`, and keep the two compose blocks (labels included) in step.
