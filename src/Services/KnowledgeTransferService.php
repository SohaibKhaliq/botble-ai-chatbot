<?php

namespace Botble\TrevoraChatbot\Services;

use Botble\TrevoraChatbot\Models\ChatbotEntry;
use Botble\TrevoraChatbot\Supports\ChatbotLanguages;

/**
 * Knowledge-base import/export in JSON, CSV and TXT.
 * Import upserts by entry name: existing names are updated, new names created.
 */
class KnowledgeTransferService
{
    public const FORMATS = ['json', 'csv', 'txt'];

    public function export(string $format): array
    {
        $entries = ChatbotEntry::query()->orderBy('order')->orderBy('id')->get();

        return match ($format) {
            'csv' => ['content' => $this->exportCsv($entries), 'filename' => 'chatbot-knowledge.csv', 'mime' => 'text/csv'],
            'txt' => ['content' => $this->exportTxt($entries), 'filename' => 'chatbot-knowledge.txt', 'mime' => 'text/plain'],
            default => ['content' => $this->exportJson($entries), 'filename' => 'chatbot-knowledge.json', 'mime' => 'application/json'],
        };
    }

    /**
     * @return array{created: int, updated: int, skipped: int}
     */
    public function import(string $content, string $format): array
    {
        $rows = match ($format) {
            'csv' => $this->parseCsv($content),
            'txt' => $this->parseTxt($content),
            default => $this->parseJson($content),
        };

        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            $data = $this->normalizeRow($row);

            if ($data === null) {
                $skipped++;

                continue;
            }

            $existing = ChatbotEntry::query()->where('name', $data['name'])->first();

            if ($existing) {
                $existing->update($data);
                $updated++;
            } else {
                ChatbotEntry::query()->create($data);
                $created++;
            }
        }

        return ['created' => $created, 'updated' => $updated, 'skipped' => $skipped];
    }

    protected function exportJson($entries): string
    {
        $data = $entries->map(fn (ChatbotEntry $entry) => [
            'name' => $entry->name,
            'category' => $entry->category,
            'priority' => (int) $entry->priority,
            'order' => (int) $entry->order,
            'is_active' => (bool) $entry->is_active,
            'keywords' => $this->keywordsMap($entry),
            'answers' => $this->answersMap($entry),
        ])->all();

        return json_encode(['entries' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?: '{"entries":[]}';
    }

    protected function exportCsv($entries): string
    {
        $locales = ChatbotLanguages::configured();
        $handle = fopen('php://temp', 'r+');

        $header = ['name', 'category', 'priority', 'order', 'is_active'];

        foreach ($locales as $locale) {
            $header[] = 'keywords_' . $locale;
            $header[] = 'answer_' . $locale;
        }

        fputcsv($handle, $header);

        foreach ($entries as $entry) {
            $keywords = $this->keywordsMap($entry);
            $answers = $this->answersMap($entry);
            $row = [$entry->name, $entry->category, (int) $entry->priority, (int) $entry->order, $entry->is_active ? 1 : 0];

            foreach ($locales as $locale) {
                $row[] = $keywords[$locale] ?? '';
                $row[] = $answers[$locale] ?? '';
            }

            fputcsv($handle, $row);
        }

        rewind($handle);
        $content = stream_get_contents($handle) ?: '';
        fclose($handle);

        return $content;
    }

    protected function exportTxt($entries): string
    {
        $blocks = [];

        foreach ($entries as $entry) {
            $keywords = $this->keywordsMap($entry);
            $answers = $this->answersMap($entry);
            $lines = [
                'Name: ' . $entry->name,
                'Category: ' . $entry->category,
                'Priority: ' . (int) $entry->priority,
                'Order: ' . (int) $entry->order,
                'Active: ' . ($entry->is_active ? 'yes' : 'no'),
            ];

            foreach ($keywords as $locale => $value) {
                if (trim((string) $value) !== '') {
                    $lines[] = 'Keywords (' . $locale . '): ' . $value;
                }
            }

            foreach ($answers as $locale => $value) {
                if (trim((string) $value) !== '') {
                    $lines[] = 'Answer (' . $locale . '): ' . $value;
                }
            }

            $blocks[] = implode("\n", $lines);
        }

        return implode("\n---\n", $blocks) . "\n";
    }

    protected function parseJson(string $content): array
    {
        $decoded = json_decode($content, true);

        if (! is_array($decoded)) {
            return [];
        }

        $rows = $decoded['entries'] ?? $decoded;

        return is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
    }

    protected function parseCsv(string $content): array
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $header = fgetcsv($handle);

        if (! is_array($header)) {
            fclose($handle);

            return [];
        }

        $header = array_map(fn ($column) => trim((string) $column), $header);
        $rows = [];

        while (($line = fgetcsv($handle)) !== false) {
            if (count($line) === 1 && trim((string) $line[0]) === '') {
                continue;
            }

            $row = [];

            foreach ($header as $index => $column) {
                $row[$column] = $line[$index] ?? '';
            }

            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    protected function parseTxt(string $content): array
    {
        $rows = [];

        foreach (preg_split('/^---\s*$/m', $content) ?: [] as $block) {
            $block = trim($block);

            if ($block === '') {
                continue;
            }

            $row = ['keywords' => [], 'answers' => []];
            $currentKey = null;
            $currentLocale = null;

            foreach (preg_split('/\r\n|\r|\n/', $block) ?: [] as $line) {
                if (preg_match('/^(Name|Category|Priority|Order|Active):\s*(.*)$/', $line, $match)) {
                    $currentKey = strtolower($match[1]);
                    $currentLocale = null;
                    $row[$currentKey === 'active' ? 'is_active' : $currentKey] = trim($match[2]);

                    continue;
                }

                if (preg_match('/^(Keywords|Answer)\s*\(([a-zA-Z_]+)\):\s*(.*)$/', $line, $match)) {
                    $currentKey = strtolower($match[1]) === 'keywords' ? 'keywords' : 'answers';
                    $currentLocale = $match[2];
                    $row[$currentKey][$currentLocale] = trim($match[3]);

                    continue;
                }

                if ($currentKey !== null && trim($line) !== '') {
                    if ($currentLocale !== null) {
                        $row[$currentKey][$currentLocale] = trim(($row[$currentKey][$currentLocale] ?? '') . "\n" . trim($line));
                    } else {
                        $key = $currentKey === 'active' ? 'is_active' : $currentKey;
                        $row[$key] = trim(($row[$key] ?? '') . ' ' . trim($line));
                    }
                }
            }

            $rows[] = $row;
        }

        return $rows;
    }

    protected function normalizeRow(array $row): ?array
    {
        $name = trim((string) ($row['name'] ?? ''));

        if ($name === '') {
            return null;
        }

        $locales = ChatbotLanguages::configured();
        $default = ChatbotLanguages::defaultLocale();

        $keywords = [];
        $answers = [];

        if (isset($row['keywords']) && is_array($row['keywords'])) {
            foreach ($row['keywords'] as $locale => $value) {
                if (trim((string) $value) !== '') {
                    $keywords[(string) $locale] = trim((string) $value);
                }
            }
        }

        if (isset($row['answers']) && is_array($row['answers'])) {
            foreach ($row['answers'] as $locale => $value) {
                if (trim((string) $value) !== '') {
                    $answers[(string) $locale] = trim((string) $value);
                }
            }
        }

        foreach ($locales as $locale) {
            if (! empty($row['keywords_' . $locale])) {
                $keywords[$locale] = trim((string) $row['keywords_' . $locale]);
            }

            if (! empty($row['answer_' . $locale])) {
                $answers[$locale] = trim((string) $row['answer_' . $locale]);
            }
        }

        if ($answers === [] && ! empty($row['answer_en'])) {
            $answers['en'] = trim((string) $row['answer_en']);
        }

        if (($answers[$default] ?? '') === '') {
            return null;
        }

        $active = $row['is_active'] ?? true;
        $isActive = is_bool($active) ? $active : ! in_array(strtolower((string) $active), ['0', 'no', 'false', ''], true);

        return [
            'name' => $name,
            'category' => trim((string) ($row['category'] ?? 'general')) ?: 'general',
            'priority' => (int) ($row['priority'] ?? 0),
            'order' => (int) ($row['order'] ?? 0),
            'is_active' => $isActive,
            'keywords' => $keywords[$default] ?? ($keywords['en'] ?? ''),
            'keywords_map' => $keywords,
            'answer_en' => $answers['en'] ?? $answers[$default],
            'answer_ar' => $answers['ar'] ?? null,
            'answers' => $answers,
        ];
    }

    protected function keywordsMap(ChatbotEntry $entry): array
    {
        $map = is_array($entry->keywords_map) ? $entry->keywords_map : [];

        if ($map === [] && trim((string) $entry->keywords) !== '') {
            $map = ['en' => $entry->keywords];
        }

        return $map;
    }

    protected function answersMap(ChatbotEntry $entry): array
    {
        $map = is_array($entry->answers) ? $entry->answers : [];

        if ($map === []) {
            $map = array_filter(['en' => $entry->answer_en, 'ar' => $entry->answer_ar]);
        }

        return $map;
    }
}
