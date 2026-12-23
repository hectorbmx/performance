<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class CrossfitWodRules
{
    public function promptCatalog(): string
    {
        $catalog = config('crossfit_movements');
        $movements = [];
        foreach ($catalog['movements'] as $category => $rows) {
            foreach ($rows as $code => [$name, $minimumLevel, $scales]) {
                $movements[] = [
                    'code' => $code,
                    'name' => $name,
                    'category' => $catalog['categories'][$category],
                    'minimum_level' => $minimumLevel,
                    'scales' => $scales,
                ];
            }
        }

        return json_encode(['version' => $catalog['version'], 'movements' => $movements], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public function normalize(array $content, string $level, int $duration): array
    {
        $draft = validator($content, [
            'title' => 'required|string|max:150',
            'description' => 'required|string|max:1500',
            'stimulus' => 'required|string|max:100',
            'sections' => 'required|array|min:1|max:8',
            'sections.*.name' => 'required|string|max:100',
            'sections.*.minutes' => 'required|integer|min:1|max:180',
            'sections.*.instructions' => 'required|string|max:500',
            'sections.*.movements' => 'present|array|max:10',
            'sections.*.movements.*.code' => 'required|string|max:80',
            'sections.*.movements.*.dose' => 'required|string|max:100',
            'sections.*.movements.*.scale_code' => 'present|nullable|string|max:80',
        ])->validate();

        $catalog = config('crossfit_movements');
        $movements = [];
        foreach ($catalog['movements'] as $rows) {
            $movements += $rows;
        }
        $rank = ['beginner' => 0, 'intermediate' => 1, 'advanced' => 2];
        $total = array_sum(array_column($draft['sections'], 'minutes'));
        if ($total !== $duration) {
            throw ValidationException::withMessages(['ai' => "Las secciones suman {$total} min y deben sumar {$duration} min. Vuelve a generar el borrador."]);
        }

        $sections = [];
        foreach ($draft['sections'] as $section) {
            $lines = [];
            foreach ($section['movements'] as $movement) {
                $code = $movement['code'];
                $scale = $movement['scale_code'];
                if (!isset($movements[$code])) {
                    throw ValidationException::withMessages(['ai' => "La IA propuso un movimiento fuera del catálogo ({$code}). Vuelve a generar el borrador."]);
                }
                [$name, $minimumLevel, $allowedScales] = $movements[$code];
                if ($scale !== null && $scale !== '') {
                    if (!in_array($scale, $allowedScales, true) || !isset($movements[$scale]) || $rank[$movements[$scale][1]] > $rank[$level]) {
                        throw ValidationException::withMessages(['ai' => "La IA propuso un escalado no aprobado para {$name}. Vuelve a generar el borrador."]);
                    }
                } elseif ($rank[$minimumLevel] > $rank[$level]) {
                    throw ValidationException::withMessages(['ai' => "{$name} requiere un escalado aprobado para este nivel. Vuelve a generar el borrador."]);
                }

                $line = e($movement['dose']).' · '.e($name);
                if ($scale) {
                    $line .= ' <em>Escalado: '.e($movements[$scale][0]).'</em>';
                }
                $lines[] = '<li>'.$line.'</li>';
            }

            $html = '<p><strong>'.(int) $section['minutes'].' min</strong> · '.e($section['instructions']).'</p>';
            if ($lines) {
                $html .= '<ul>'.implode('', $lines).'</ul>';
            }
            $sections[] = ['name' => $section['name'], 'body_html' => $html];
        }

        return [
            'title' => $draft['title'],
            'description' => $draft['description'],
            'goal' => $draft['stimulus'],
            'sections' => $sections,
            'rules_version' => $catalog['version'],
        ];
    }
}
