<?php declare(strict_types=1);

require_once __DIR__.'/vendor/autoload.php';

use League\HTMLToMarkdown\HtmlConverter;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Yaml\Yaml;
use function Symfony\Component\String\u;

set_time_limit(0);

////////
$url = getenv('DRUPAL_URL') ? getenv('DRUPAL_URL') : 'https://DRUPAL_DOMAIN/jsonapi/node/article?include=field_tags';
$username = getenv('USERNAME') ? getenv('USERNAME') : '';
$password = getenv('PASSWORD') ? getenv('PASSWORD') : '';
////////

$client = HttpClient::create();
$converter = new HtmlConverter();
$requestOptions = empty($username) && empty($password) ? [] : [
    'auth_basic' => [$username, $password],
];

do {
    $response = $client->request('GET', $url, $requestOptions)->toArray();

    $tags = [];
    foreach ($response['included'] ?? [] as $included) {
        $type = $included['type'] ?? null;
        $name = $included['attributes']['name'] ?? null;

        if ($type !== 'taxonomy_term--tags' || $name === null) {
            continue;
        }

        $tags[$included['id']] = $name;
    }

    foreach ($response['data'] ?? [] as $node) {
        $id = $node['id'] ?? null;
        $title = $node['attributes']['title'] ?? null;
        $html = $node['attributes']['body']['value'] ?? null;

        $nodeTagsIds = array_column($node['relationships']['field_tags']['data'] ?? [], 'id');
        $nodeTags = array_filter(array_map(
            fn($tagId) => $tags[$tagId] ?? null,
            $nodeTagsIds
        ));

        $markdownContent = $html ? $converter->convert($html) : null;
        $links = array_map(
            fn (array $link) => $link['uri'] ?? null,
            $node['attributes']['field_related_links'] ?? []
        );

        $title = u($title)->replaceMatches('/[\/:\*\?"<>|\\\\]/', ' ')->trim()->toString();

        $frontMatter = [
            'title' => $title,
            'tags' => array_map(
                fn (string $tag) => u($tag)->ascii()->lower()->replaceMatches('/(\s+|\.)/', '-')->trim()->toString(),
                $nodeTags,
            ),
        ];

        $linksCount = count($links);

        if ($linksCount === 1) {
            $frontMatter['source'] = current($links);
        } else if ($linksCount > 1) {
            $frontMatter['links'] = $links;
        }

        $frontMatterYaml = Yaml::dump($frontMatter);

        $outputFilename = sprintf('%s.md', $title);
        $outputFilepath = sprintf('%s/%s', __DIR__.'/output', $outputFilename);
        $outputContent = sprintf("---\n%s---\n%s", $frontMatterYaml, $markdownContent);
        file_put_contents($outputFilepath, $outputContent);
        printf("%s\n", $outputFilename);
    }

    $url = $response['links']['next']['href'] ?? null;
} while (!empty($url));