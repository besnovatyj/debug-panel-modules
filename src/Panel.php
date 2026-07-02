<?php

/*
 * Copyright (c) 2026 Besnovatyj. Licensed under the MIT License.
 */

declare(strict_types=1);

namespace Besnovatyj\DebugPanelModules;

use Closure;
use ReflectionFunction;
use Yii;
use yii\base\Module;
use yii\base\ViewContextInterface;

/**
 * Панель дебаг-тулбара для отображения зарегистрированных модулей приложения.
 */
class Panel extends \yii\debug\Panel implements ViewContextInterface
{
    /** @var int Максимальная глубина рекурсии при санитизации */
    private const int MAX_DEPTH = 10;

    /**
     * {@inheritdoc}
     */
    public function getName(): string
    {
        return 'Modules';
    }

    /**
     * {@inheritdoc}
     */
    public function getViewPath(): string
    {
        return __DIR__ . '/views';
    }

    /**
     * Собирает полные конфигурации всех модулей в конце запроса,
     * преобразуя несериализуемые значения в строковое представление.
     * Для каждого модуля сохраняется метаинформация: id, класс, статус
     * загрузки и полный санитизированный конфиг.
     *
     * {@inheritdoc}
     */
    public function save(): array
    {
        $rawModules = Yii::$app->getModules();
        $data = [];

        foreach ($rawModules as $id => $module) {
            $loaded = $module instanceof Module;

            if ($loaded) {
                $class = get_class($module);
            } elseif (is_array($module)) {
                $class = $module['class'] ?? $module['__class'] ?? '(unknown)';
            } elseif (is_string($module)) {
                $class = $module;
            } else {
                $class = '(unknown)';
            }

            $data[$id] = [
                'id' => (string)$id,
                'class' => (string)$class,
                'loaded' => $loaded,
                'config' => $this->sanitize($module),
            ];
        }

        ksort($data);

        return ['modules' => $data];
    }

    /**
     * {@inheritdoc}
     */
    public function getSummary(): string
    {
        $modules = $this->data['modules'] ?? [];
        $loaded = 0;
        foreach ($modules as $info) {
            if (!empty($info['loaded'])) {
                $loaded++;
            }
        }

        return Yii::$app->view->render('summary', [
            'url' => $this->getUrl(),
            'count' => count($modules),
            'loaded' => $loaded,
        ], $this);
    }

    /**
     * {@inheritdoc}
     */
    public function getDetail(): string
    {
        return Yii::$app->view->render('detail', [
            'modules' => $this->data['modules'] ?? [],
        ], $this);
    }

    /**
     * Рекурсивно преобразует любое значение в сериализуемый вид.
     *
     * - scalar/null — как есть
     * - array — рекурсивный обход
     * - Closure — строка с сигнатурой и расположением в файле
     * - Module (загруженный) — массив публичных свойств через get_object_vars()
     * - Прочие объекты — строка с именем класса
     * - resource — строка с типом ресурса
     *
     * @param mixed $value
     * @param int $depth
     * @return mixed
     */
    private function sanitize(mixed $value, int $depth = 0): mixed
    {
        if ($depth >= self::MAX_DEPTH) {
            return '(*max depth*)';
        }

        if (is_scalar($value) || $value === null) {
            return $value;
        }

        if (is_array($value)) {
            $result = [];
            foreach ($value as $k => $v) {
                $result[$k] = $this->sanitize($v, $depth + 1);
            }
            return $result;
        }

        if ($value instanceof Closure) {
            return $this->describeClosure($value);
        }

        if ($value instanceof Module) {
            return $this->describeModule($value, $depth);
        }

        if (is_object($value)) {
            return '(object) ' . get_class($value);
        }

        if (is_resource($value)) {
            return '(resource) ' . get_resource_type($value);
        }

        return '(unknown type)';
    }

    /**
     * Извлекает строковое описание Closure: файл, строка, параметры.
     *
     * @param Closure $closure
     * @return string
     */
    private function describeClosure(Closure $closure): string
    {
        try {
            $ref = new ReflectionFunction($closure);
            $params = [];
            foreach ($ref->getParameters() as $param) {
                $params[] = '$' . $param->getName();
            }
            $signature = '(' . implode(', ', $params) . ')';
            $file = $ref->getFileName();
            $line = $ref->getStartLine();

            return "(Closure) {$signature} in {$file}:{$line}";
        } catch (\Throwable) {
            return '(Closure)';
        }
    }

    /**
     * Извлекает полную конфигурацию загруженного модуля
     * через get_object_vars(), рекурсивно санитизируя значения.
     *
     * @param Module $module
     * @param int $depth
     * @return array
     */
    private function describeModule(Module $module, int $depth): array
    {
        $vars = get_object_vars($module);
        $result = ['__class__' => get_class($module)];

        foreach ($vars as $k => $v) {
            // Пропускаем ссылку на родительский модуль (обычно — само приложение)
            if ($k === 'module') {
                $result[$k] = $v instanceof Module
                    ? '(parent) ' . get_class($v)
                    : $this->sanitize($v, $depth + 1);
                continue;
            }
            $result[$k] = $this->sanitize($v, $depth + 1);
        }

        return $result;
    }
}
