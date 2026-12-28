<?php

declare(strict_types=1);

namespace App\Web\Portal\Blog;

use App\Blog\PostField;
use App\Blog\PostRepository;
use App\Content\ContentBlockRepository;
use App\Shared\SiteIdentity;
use App\Web\Portal\Locale;
use App\Web\Portal\PortalRoute;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UriInterface;
use Yiisoft\Http\Header;

final readonly class Feed
{
    private const RSS_TYPE = 'application/rss+xml; charset=UTF-8';
    private const ATOM_TYPE = 'application/atom+xml; charset=UTF-8';
    private const JSON_TYPE = 'application/feed+json';
    private const JSON_FEED_VERSION = 'https://jsonfeed.org/version/1.1';
    private const UNDATED_PUBLICATION = '1970-01-01';
    private const PUBLICATION_TIME_ZONE = 'UTC';
    private const XML_ENCODING = 'UTF-8';
    private const DESCRIPTION_BLOCK = 'blog.feed.description';
    private const NO_URI_COMPONENT = '';
    private const JSON_ID = 'id';
    private const JSON_URL = 'url';
    private const JSON_TITLE = 'title';
    private const JSON_CONTENT_TEXT = 'content_text';
    private const JSON_DATE_PUBLISHED = 'date_published';
    private const JSON_VERSION = 'version';
    private const JSON_DESCRIPTION = 'description';
    private const JSON_HOME_PAGE_URL = 'home_page_url';
    private const JSON_FEED_URL = 'feed_url';
    private const JSON_LANGUAGE = 'language';
    private const JSON_ITEMS = 'items';
    private const LATEST_ITEM = 0;
    private const XML_DECLARATION = '<?xml version="1.0" encoding="UTF-8"?>';
    private const RSS_CHANNEL = '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel><title>%s</title><link>%s</link><language>%s</language><description>%s</description><atom:link rel="self" type="application/rss+xml" href="%s"/>';
    private const RSS_ITEM = '<item><title>%s</title><link>%s</link><guid>%s</guid><pubDate>%s</pubDate><description>%s</description></item>';
    private const RSS_END = '</channel></rss>';
    private const ATOM_FEED = '<feed xmlns="http://www.w3.org/2005/Atom" xml:lang="%s"><id>%s</id><title>%s</title><subtitle>%s</subtitle><author><name>%s</name></author><updated>%s</updated><link rel="alternate" href="%s"/><link rel="self" href="%s"/>';
    private const ATOM_ENTRY = '<entry><id>%s</id><title>%s</title><link href="%s"/><updated>%s</updated><published>%s</published><summary>%s</summary></entry>';
    private const ATOM_END = '</feed>';

    public function __construct(
        private PostRepository $posts,
        private ResponseFactoryInterface $responses,
        private Locale $locale,
        private SiteIdentity $identity,
        private ContentBlockRepository $contentBlocks,
    ) {}

    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        [$uri, $blog] = $this->feedLinks($request);
        $response = $this->responses->createResponse()->withHeader(
            Header::CONTENT_TYPE,
            self::RSS_TYPE,
        );
        $body = $response->getBody();
        $body->write(sprintf(
            self::XML_DECLARATION . self::RSS_CHANNEL,
            $this->xml($this->feedTitle()),
            $this->xml($blog),
            $this->locale->language(),
            $this->xml($this->aboutDescription()),
            $this->xml((string) $uri),
        ));

        foreach ($this->posts->feedItems($this->locale->language()) as $post) {
            $url = $this->xml((string) $uri->withPath($this->locale->path(PortalRoute::POSTS . $post[PostField::SLUG] . PortalRoute::ROOT)));
            $date = $this->date($post[PostField::PUBLISHED_AT]);
            $body->write(sprintf(
                self::RSS_ITEM,
                $this->xml($post[PostField::TITLE]),
                $url,
                $url,
                $date->format(DateTimeInterface::RSS),
                $this->xml($post[PostField::SUMMARY]),
            ));
        }

        $body->write(self::RSS_END);

        return $response;
    }

    public function atom(ServerRequestInterface $request): ResponseInterface
    {
        [$uri, $blog] = $this->feedLinks($request);
        $language = $this->locale->language();
        $posts = $this->posts->feedItems($language);
        $updated = $this->date($posts[self::LATEST_ITEM][PostField::PUBLISHED_AT] ?? null);

        $response = $this->responses->createResponse()->withHeader(
            Header::CONTENT_TYPE,
            self::ATOM_TYPE,
        );
        $body = $response->getBody();
        $body->write(sprintf(
            self::XML_DECLARATION . self::ATOM_FEED,
            $this->xml($language),
            $this->xml($blog),
            $this->xml($this->feedTitle()),
            $this->xml($this->aboutDescription()),
            $this->xml($this->identity->author),
            $updated->format(DateTimeInterface::ATOM),
            $this->xml($blog),
            $this->xml((string) $uri),
        ));

        foreach ($posts as $post) {
            $url = $this->xml((string) $uri->withPath($this->locale->path(PortalRoute::POSTS . $post[PostField::SLUG] . PortalRoute::ROOT)));
            $date = $this->date($post[PostField::PUBLISHED_AT])->format(DateTimeInterface::ATOM);
            $body->write(sprintf(
                self::ATOM_ENTRY,
                $url,
                $this->xml($post[PostField::TITLE]),
                $url,
                $date,
                $date,
                $this->xml($post[PostField::SUMMARY]),
            ));
        }

        $body->write(self::ATOM_END);

        return $response;
    }

    public function json(ServerRequestInterface $request): ResponseInterface
    {
        [$uri, $blog] = $this->feedLinks($request);
        $language = $this->locale->language();
        $items = [];

        foreach ($this->posts->feedItems($language) as $post) {
            $url = (string) $uri->withPath($this->locale->path(PortalRoute::POSTS . $post[PostField::SLUG] . PortalRoute::ROOT));
            $items[] = [
                self::JSON_ID => $url,
                self::JSON_URL => $url,
                self::JSON_TITLE => $post[PostField::TITLE],
                self::JSON_CONTENT_TEXT => $post[PostField::SUMMARY],
                self::JSON_DATE_PUBLISHED => $this->date($post[PostField::PUBLISHED_AT])->format(DateTimeInterface::ATOM),
            ];
        }

        $response = $this->responses->createResponse()->withHeader(
            Header::CONTENT_TYPE,
            self::JSON_TYPE,
        );
        $response->getBody()->write(json_encode(
            [
                self::JSON_VERSION => self::JSON_FEED_VERSION,
                self::JSON_TITLE => $this->feedTitle(),
                self::JSON_DESCRIPTION => $this->aboutDescription(),
                self::JSON_HOME_PAGE_URL => $blog,
                self::JSON_FEED_URL => (string) $uri,
                self::JSON_LANGUAGE => $language,
                self::JSON_ITEMS => $items,
            ],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        ));

        return $response;
    }

    /** @return array{UriInterface, string} */
    private function feedLinks(ServerRequestInterface $request): array
    {
        $uri = $request->getUri()->withQuery(self::NO_URI_COMPONENT)->withFragment(self::NO_URI_COMPONENT);
        $blog = (string) $uri->withPath($this->locale->path(PortalRoute::POSTS));
        return [
            $uri,
            $blog,
        ];
    }

    private function date(?string $publishedAt): DateTimeImmutable
    {
        return new DateTimeImmutable(
            $publishedAt ?? self::UNDATED_PUBLICATION,
            new DateTimeZone(self::PUBLICATION_TIME_ZONE),
        );
    }

    private function xml(string $text): string
    {
        return htmlspecialchars(
            $text,
            ENT_XML1 | ENT_QUOTES | ENT_DISALLOWED | ENT_SUBSTITUTE,
            self::XML_ENCODING,
        );
    }

    private function feedTitle(): string
    {
        $authorParameter = 'author';
        return $this->locale->translate(
            'blog.feed_title',
            [$authorParameter => $this->identity->author],
        );
    }

    private function aboutDescription(): string
    {
        return $this->contentBlocks->required(
            self::DESCRIPTION_BLOCK,
            $this->locale->language(),
        );
    }
}
