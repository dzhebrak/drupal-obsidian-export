Export articles from a Drupal site via JSON:API and convert them into Markdown files with front matter, ready to be dropped into an Obsidian vault.

## Build

```bash
docker build -t drupal-obsidian-export .
```

## Run

```bash
docker run -it --rm -v "$PWD/output":/app/output drupal-obsidian-export
```
You can use the following environment variables:

* `DRUPAL_URL` - json api url, for example, https://DRUPAL_DOMAIN/jsonapi/node/article?include=field_tags 
* `USERNAME` - username for authenticating with the Drupal website (if authentication is required),
* `PASSWORD` - user password

Example:

```bash
docker run -it --rm -v "$PWD/output":/app/output -e DRUPAL_URL='https://DRUPAL_DOMAIN/jsonapi/node/article?include=field_tags' drupal-obsidian-export
```