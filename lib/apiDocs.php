<?php
/**
 * Human-readable API guides rendered from docs/api/*.md.
 *
 * The Markdown files stay the canonical source for agents (llms-full.txt and
 * the static /docs/api/*.md files); these helpers render the same content as
 * regular site pages inside includes/layout.php.
 */

/** @return array<string, array{file: string, title_key: string, desc_key: string, icon: string}> */
function api_guide_definitions(): array {
  return [
    'agent-quickstart' => [
      'file' => 'agent-quickstart.md',
      'title_key' => 'docs_guide_quickstart_title',
      'desc_key' => 'docs_guide_quickstart_desc',
      'icon' => 'fas fa-rocket',
    ],
    'authentication' => [
      'file' => 'authentication.md',
      'title_key' => 'docs_guide_authentication_title',
      'desc_key' => 'docs_guide_authentication_desc',
      'icon' => 'fas fa-lock',
    ],
    'tokens' => [
      'file' => 'tokens.md',
      'title_key' => 'docs_guide_tokens_title',
      'desc_key' => 'docs_guide_tokens_desc',
      'icon' => 'fas fa-key',
    ],
    'storage' => [
      'file' => 'storage.md',
      'title_key' => 'docs_guide_storage_title',
      'desc_key' => 'docs_guide_storage_desc',
      'icon' => 'fas fa-database',
    ],
  ];
}

/** @return string[] */
function api_guide_slugs(): array {
  return array_keys(api_guide_definitions());
}

/**
 * Navigation items for the API guides sidebar.
 *
 * @return array<int, array{slug: string, title: string, description: string, path: string, markdown_path: string, icon: string}>
 */
function api_guide_nav(): array {
  $items = [];
  foreach (api_guide_definitions() as $slug => $meta) {
    $items[] = [
      'slug' => $slug,
      'title' => (string)__($meta['title_key']),
      'description' => (string)__($meta['desc_key']),
      'path' => '/docs/api/' . $slug,
      'markdown_path' => '/docs/api/' . $meta['file'],
      'icon' => $meta['icon'],
    ];
  }
  return $items;
}

/**
 * Load one API guide: metadata, Markdown source and rendered HTML.
 *
 * Translated copies live in docs/api/{lang}/*.md and take precedence for the
 * current site language. The English files in docs/api/ stay the canonical
 * source for agents (llms-full.txt and the static .md files).
 *
 * @return array{slug: string, file: string, language: string, path: string, markdown_path: string, title: string, description: string, markdown: string, html: string}|null
 */
function api_guide_load(string $slug, ?string $lang = null): ?array {
  global $currentLang, $availableLangs, $defaultLang;
  $definitions = api_guide_definitions();
  if (!isset($definitions[$slug])) {
    return null;
  }
  $meta = $definitions[$slug];
  if ($lang === null) {
    $lang = isset($currentLang) && is_string($currentLang) ? $currentLang : 'en';
  }
  $allowed = isset($availableLangs) && is_array($availableLangs) ? $availableLangs : ['en', 'it', 'es', 'fr', 'de'];
  if (!in_array($lang, $allowed, true)) {
    $lang = isset($defaultLang) && is_string($defaultLang) ? $defaultLang : 'en';
  }
  $baseDir = dirname(__DIR__) . '/docs/api/';
  $localizedPath = $baseDir . $lang . '/' . $meta['file'];
  $path = ($lang !== 'en' && is_file($localizedPath)) ? $localizedPath : $baseDir . $meta['file'];
  if (!is_file($path)) {
    return null;
  }
  $markdown = (string)file_get_contents($path);
  return [
    'slug' => $slug,
    'file' => $meta['file'],
    'language' => $lang,
    'path' => '/docs/api/' . $slug,
    'markdown_path' => '/docs/api/' . $meta['file'],
    'title' => (string)__($meta['title_key']),
    'description' => (string)__($meta['desc_key']),
    'markdown' => $markdown,
    'html' => api_markdown_render($markdown),
  ];
}

/** Rewrite relative Markdown links so the human pages point to each other. */
function api_md_resolve_href(string $href): string {
  if (preg_match('~^(https?://|mailto:|/docs/api/|/|#)~i', $href) === 1) {
    if (preg_match('~^/docs/api/([a-z0-9-]+)\.md(#.*)?$~i', $href, $m) === 1 && in_array($m[1], api_guide_slugs(), true)) {
      return '/docs/api/' . $m[1] . ($m[2] ?? '');
    }
    return $href;
  }
  if (preg_match('~^([a-z0-9-]+)\.md(#.*)?$~i', $href, $m) === 1) {
    $slug = $m[1];
    if (in_array($slug, api_guide_slugs(), true)) {
      return '/docs/api/' . $slug . ($m[2] ?? '');
    }
    return '/docs/api/' . $slug . '.md' . ($m[2] ?? '');
  }
  return $href;
}

/** Return a safe href for HTML output, or null when the URL is not allowed. */
function api_md_safe_href(string $href): ?string {
  $href = trim($href);
  if ($href === '' || preg_match('/[\x00-\x1F\x7F\s]/', $href) === 1) {
    return null;
  }
  if (str_starts_with($href, '//')) {
    return null;
  }
  if ($href[0] === '/' || $href[0] === '#') {
    return $href;
  }
  if (preg_match('~^(https?://|mailto:)~i', $href) === 1) {
    return $href;
  }
  if (preg_match('~^[a-z][a-z0-9+.-]*:~i', $href) === 1) {
    return null;
  }
  return $href;
}

function api_md_heading_id(string $text): string {
  $plain = preg_replace('/`([^`]*)`/', '$1', $text) ?? $text;
  $plain = html_entity_decode(strip_tags($plain), ENT_QUOTES, 'UTF-8');
  $plain = strtolower($plain);
  $plain = preg_replace('/[^a-z0-9]+/', '-', $plain) ?? $plain;
  return trim($plain, '-') ?: 'section';
}

/** Inline Markdown: code spans, links, bold. Input is plain text, output is safe HTML. */
function api_md_inline(string $text): string {
  $html = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

  $codes = [];
  $html = preg_replace_callback('/`([^`]+)`/', function (array $m) use (&$codes): string {
    $codes[] = '<code class="inline-code">' . $m[1] . '</code>';
    return "\x00C" . (count($codes) - 1) . "\x00";
  }, $html) ?? $html;

  $links = [];
  $html = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function (array $m) use (&$links): string {
    $href = api_md_safe_href(api_md_resolve_href($m[2]));
    if ($href === null) {
      $links[] = '<span>' . $m[1] . '</span>';
    } else {
      $external = preg_match('#^https?://#i', $href) === 1;
      $attrs = $external ? ' target="_blank" rel="noopener noreferrer"' : '';
      $links[] = '<a href="' . htmlspecialchars($href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"' . $attrs . '>' . $m[1] . '</a>';
    }
    return "\x00L" . (count($links) - 1) . "\x00";
  }, $html) ?? $html;

  $html = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $html) ?? $html;

  $html = preg_replace_callback('/\x00L(\d+)\x00/', function (array $m) use ($links): string {
    return $links[(int)$m[1]] ?? '';
  }, $html) ?? $html;

  $html = preg_replace_callback('/\x00C(\d+)\x00/', function (array $m) use ($codes): string {
    return $codes[(int)$m[1]] ?? '';
  }, $html) ?? $html;

  return $html;
}

function api_md_code_block(string $lang, string $code): string {
  $labels = [
    'bash' => 'Shell',
    'sh' => 'Shell',
    'python' => 'Python',
    'javascript' => 'JavaScript',
    'js' => 'JavaScript',
    'json' => 'JSON',
  ];
  $key = strtolower($lang);
  $label = $labels[$key] ?? ($lang !== '' ? $lang : 'Code');
  $copyLabel = (string)__('settings_tokens_copy');
  $copiedLabel = (string)__('settings_tokens_copied');

  return '<div class="api-guide-code">'
    . '<div class="api-guide-code__head">'
    . '<span class="api-guide-code__lang">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>'
    . '<button type="button" class="api-guide-code__copy" data-copy-code data-copied-label="' . htmlspecialchars($copiedLabel, ENT_QUOTES, 'UTF-8') . '">'
    . '<i class="far fa-copy"></i> <span>' . htmlspecialchars($copyLabel, ENT_QUOTES, 'UTF-8') . '</span>'
    . '</button>'
    . '</div>'
    . '<pre class="api-guide-code__pre"><code>' . htmlspecialchars($code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>'
    . '</div>';
}

/** @return string[] */
function api_md_table_cells(string $line): array {
  $line = trim($line);
  $line = preg_replace('/^\|/', '', $line) ?? $line;
  $line = preg_replace('/\|$/', '', $line) ?? $line;
  $cells = [];
  $buffer = '';
  $inCode = false;
  $length = strlen($line);
  for ($i = 0; $i < $length; $i++) {
    $char = $line[$i];
    if ($char === '`') {
      $inCode = !$inCode;
      $buffer .= $char;
      continue;
    }
    if ($char === '|' && !$inCode) {
      $cells[] = trim($buffer);
      $buffer = '';
      continue;
    }
    $buffer .= $char;
  }
  $cells[] = trim($buffer);
  return $cells;
}

/** @param string[] $lines */
function api_md_table_html(array $lines): ?string {
  if (count($lines) < 2) {
    return null;
  }
  $header = api_md_table_cells($lines[0]);
  $separator = api_md_table_cells($lines[1]);
  if (count($header) !== count($separator)) {
    return null;
  }
  foreach ($separator as $cell) {
    if (preg_match('/^:?-{2,}:?$/', $cell) !== 1) {
      return null;
    }
  }
  $html = '<div class="api-guide__table-wrap"><table><thead><tr>';
  foreach ($header as $cell) {
    $html .= '<th>' . api_md_inline($cell) . '</th>';
  }
  $html .= '</tr></thead><tbody>';
  foreach (array_slice($lines, 2) as $line) {
    $cells = api_md_table_cells($line);
    $html .= '<tr>';
    for ($i = 0; $i < count($header); $i++) {
      $html .= '<td>' . api_md_inline($cells[$i] ?? '') . '</td>';
    }
    $html .= '</tr>';
  }
  return $html . '</tbody></table></div>';
}

/** Minimal safe Markdown renderer for the API guides (headings, lists, tables, code, quotes). */
function api_markdown_render(string $markdown): string {
  $text = str_replace(["\r\n", "\r", "\0"], ["\n", "\n", ''], $markdown);

  $blocks = [];
  $text = preg_replace_callback('/^```([A-Za-z0-9_+-]*)[ \t]*\n(.*?)^```[ \t]*$/ms', function (array $m) use (&$blocks): string {
    $blocks[] = api_md_code_block($m[1], rtrim($m[2], "\n"));
    return "\n\x00B" . (count($blocks) - 1) . "\x00\n";
  }, $text) ?? $text;

  $out = [];
  $paragraph = [];
  $listType = null;
  $listItems = [];
  $tableLines = [];
  $quoteLines = [];

  $flushParagraph = function () use (&$out, &$paragraph): void {
    if ($paragraph) {
      $out[] = '<p>' . api_md_inline(implode(' ', $paragraph)) . '</p>';
      $paragraph = [];
    }
  };
  $flushList = function () use (&$out, &$listType, &$listItems): void {
    if ($listType !== null) {
      $out[] = '<' . $listType . '>';
      foreach ($listItems as $item) {
        $out[] = '<li>' . api_md_inline($item) . '</li>';
      }
      $out[] = '</' . $listType . '>';
      $listType = null;
      $listItems = [];
    }
  };
  $flushTable = function () use (&$out, &$tableLines): void {
    if ($tableLines) {
      $html = api_md_table_html($tableLines);
      if ($html !== null) {
        $out[] = $html;
      } else {
        $out[] = '<p>' . api_md_inline(implode(' ', $tableLines)) . '</p>';
      }
      $tableLines = [];
    }
  };
  $flushQuote = function () use (&$out, &$quoteLines): void {
    if ($quoteLines) {
      $out[] = '<blockquote><p>' . api_md_inline(implode(' ', $quoteLines)) . '</p></blockquote>';
      $quoteLines = [];
    }
  };
  $flushAll = function () use ($flushParagraph, $flushList, $flushTable, $flushQuote): void {
    $flushQuote();
    $flushTable();
    $flushList();
    $flushParagraph();
  };

  foreach (explode("\n", $text) as $line) {
    if (preg_match('/^\x00B(\d+)\x00$/', trim($line, " \t\r"), $m) === 1) {
      $flushAll();
      $out[] = $blocks[(int)$m[1]] ?? '';
      continue;
    }

    if (trim($line, " \t\r") === '') {
      $flushAll();
      continue;
    }

    if (str_starts_with(ltrim($line, " \t"), '|')) {
      $flushQuote();
      $flushList();
      $flushParagraph();
      $tableLines[] = trim($line, " \t\r");
      continue;
    }
    $flushTable();

    if (preg_match('/^>\s?(.*)$/', $line, $m) === 1) {
      $flushList();
      $flushParagraph();
      $quoteLines[] = $m[1];
      continue;
    }
    $flushQuote();

    if (preg_match('/^(#{1,4})\s+(.+?)\s*$/', $line, $m) === 1) {
      $flushList();
      $flushParagraph();
      $level = strlen($m[1]);
      if ($level === 1) {
        // The page header already shows the guide title.
        continue;
      }
      $tag = 'h' . min(4, $level);
      $id = api_md_heading_id($m[2]);
      $class = 'api-guide__' . $tag;
      $out[] = '<' . $tag . ' class="' . $class . '" id="' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8') . '">'
        . api_md_inline($m[2]) . '</' . $tag . '>';
      continue;
    }

    if (preg_match('/^(\s*)([-*]|\d+\.)\s+(.+)$/', $line, $m) === 1) {
      $type = ctype_digit(rtrim($m[2], '.')) ? 'ol' : 'ul';
      $flushParagraph();
      if ($listType !== null && $listType !== $type) {
        $flushList();
      }
      if ($listType === null) {
        $listType = $type;
      }
      $listItems[] = $m[3];
      continue;
    }

    if ($listType !== null && preg_match('/^\s+\S/', $line) === 1) {
      $last = count($listItems) - 1;
      if ($last >= 0) {
        $listItems[$last] .= ' ' . trim($line, " \t\r");
        continue;
      }
    }

    $flushList();
    $paragraph[] = trim($line, " \t\r");
  }

  $flushAll();

  return implode("\n", $out);
}
