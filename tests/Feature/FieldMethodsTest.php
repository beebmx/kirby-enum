<?php

use Kirby\Cms\App as Kirby;
use Kirby\Cms\Page;
use Kirby\Cms\User;
use Kirby\Content\Field;
use Kirby\Data\Data;
use Tests\Fixtures\App\Enums\Status;
use Tests\Fixtures\App\Enums\StatusInt;
use Tests\Fixtures\App\Enums\StatusPlain;

beforeEach(function () {
    App();
});

function enumPage(array $fields, array $content): Page
{
    $template = 'enum-'.md5(serialize($fields));

    Kirby::instance()->extend([
        'blueprints' => ['pages/'.$template => ['fields' => $fields]],
    ]);

    return new Page([
        'slug' => 'enum',
        'template' => $template,
        'content' => array_map(
            fn ($value) => is_array($value) ? Data::encode($value, 'yaml') : $value,
            $content
        ),
    ]);
}

dataset('enums', [
    [Status::class, 'published', Status::Published],
    [StatusInt::class, '0', StatusInt::Draft],
    [StatusPlain::class, 'Published', StatusPlain::Published],
    [Status::class.'::published()', 'published', Status::Published],
]);

it('returns the enum case of a page field', function (string $enum, string $value, UnitEnum $case) {
    $page = enumPage(['level' => ['type' => 'enum', 'enum' => $enum]], ['level' => $value]);

    expect($page->level()->toCase())->toBe($case);
})->with('enums');

it('returns the enum case of a site field', function () {
    Kirby::instance()->extend([
        'blueprints' => ['site' => ['fields' => ['status' => ['type' => 'enum', 'enum' => Status::class]]]],
    ]);

    expect((new Field(site(), 'status', 'published'))->toCase())->toBe(Status::Published);
});

it('returns the enum case of a user field', function () {
    Kirby::instance()->extend([
        'blueprints' => ['users/editor' => ['name' => 'editor', 'fields' => [
            'details' => ['type' => 'object', 'fields' => ['level' => ['type' => 'enum', 'enum' => Status::class]]],
        ]]],
    ]);

    $user = new User([
        'email' => 'editor@example.com',
        'role' => 'editor',
        'content' => ['details' => Data::encode(['level' => 'published'], 'yaml')],
    ]);

    expect($user->details()->toObject()->level()->toCase())->toBe(Status::Published);
});

it('returns null without a parent, an enum field or a value', function () {
    $page = enumPage([
        'level' => ['type' => 'enum', 'enum' => Status::class],
        'title' => ['type' => 'text'],
    ], ['level' => '', 'title' => 'Title']);

    expect((new Field(null, 'status', 'published'))->toCase())->toBeNull()
        ->and($page->title()->toCase())->toBeNull()
        ->and($page->level()->toCase())->toBeNull()
        ->and($page->missing()->toCase())->toBeNull();
});

it('returns null for values that are not cases of the enum', function (string $enum, string $value) {
    $page = enumPage(['level' => ['type' => 'enum', 'enum' => $enum]], ['level' => $value]);

    expect($page->level()->toCase())->toBeNull();
})->with([
    [Status::class, 'removed'],
    [StatusInt::class, '9'],
    [StatusInt::class, 'removed'],
    [StatusInt::class, '1.5'],
    [StatusPlain::class, 'Removed'],
]);

it('returns the enum cases of fields with multiple values', function (string $as, string $value, array $props = []) {
    $page = enumPage([
        'levels' => ['type' => 'enum', 'enum' => Status::class, 'as' => $as, ...$props],
    ], ['levels' => $value]);

    expect($page->levels()->toCases())->toBe([Status::Draft, Status::Published]);
})->with([
    ['checkboxes', 'draft, published'],
    ['multiselect', 'draft, published'],
    ['tags', 'draft, published'],
    ['tags', 'draft; published', ['separator' => ';']],
    ['multiselect', 'draft; published', ['separator' => ';']],
    ['checkboxes', 'draft, published', ['separator' => ';']],
    ['checkboxes', 'draft, removed, published'],
]);

it('skips the values that are not integers in int enums', function () {
    $page = enumPage([
        'levels' => ['type' => 'enum', 'enum' => StatusInt::class, 'as' => 'checkboxes'],
    ], ['levels' => '0, removed, 1']);

    expect($page->levels()->toCases())->toBe([StatusInt::Draft, StatusInt::Published]);
});

it('returns the enum cases of nested fields with multiple values', function () {
    $page = enumPage([
        'entries' => ['type' => 'structure', 'fields' => [
            'levels' => ['type' => 'enum', 'enum' => StatusPlain::class, 'as' => 'checkboxes'],
        ]],
    ], ['entries' => [['levels' => 'Draft, Published']]]);

    expect($page->entries()->toStructure()->first()->levels()->toCases())
        ->toBe([StatusPlain::Draft, StatusPlain::Published]);
});

it('returns an empty array without an enum field or a value', function () {
    $page = enumPage([
        'levels' => ['type' => 'enum', 'enum' => Status::class, 'as' => 'checkboxes'],
        'title' => ['type' => 'text'],
    ], ['levels' => '', 'title' => 'Title']);

    expect($page->levels()->toCases())->toBe([])
        ->and($page->title()->toCases())->toBe([])
        ->and((new Field(null, 'levels', 'draft'))->toCases())->toBe([]);
});

it('keeps toEnumCase and toEnumCases as aliases', function () {
    $page = enumPage([
        'level' => ['type' => 'enum', 'enum' => Status::class],
        'levels' => ['type' => 'enum', 'enum' => Status::class, 'as' => 'checkboxes'],
    ], ['level' => 'published', 'levels' => 'draft, published']);

    expect($page->level()->toEnumCase())->toBe(Status::Published)
        ->and($page->levels()->toEnumCases())->toBe([Status::Draft, Status::Published])
        ->and($page->missing()->toEnumCase())->toBeNull()
        ->and($page->missing()->toEnumCases())->toBe([]);
});

it('keeps the Kirby core toEnum method', function () {
    $page = enumPage(['level' => ['type' => 'enum', 'enum' => Status::class]], ['level' => 'published']);

    expect($page->level()->toEnum(Status::class))->toBe(Status::Published);
});

describe('nested fields', function () {
    it('returns the enum case inside structure and object fields', function (string $enum, string $value, UnitEnum $case) {
        $page = enumPage([
            'entries' => ['type' => 'structure', 'fields' => ['state' => ['type' => 'enum', 'enum' => $enum]]],
            'details' => ['type' => 'object', 'fields' => ['level' => ['type' => 'enum', 'enum' => $enum]]],
        ], [
            'entries' => [['state' => $value]],
            'details' => ['level' => $value],
        ]);

        expect($page->entries()->toStructure()->first()->state()->toCase())->toBe($case)
            ->and($page->details()->toObject()->level()->toCase())->toBe($case);
    })->with('enums');

    it('returns the enum case of deeply nested fields', function () {
        $page = enumPage([
            'groups' => ['type' => 'structure', 'fields' => [
                'details' => ['type' => 'object', 'fields' => [
                    'entries' => ['type' => 'structure', 'fields' => [
                        'State' => ['type' => 'enum', 'enum' => Status::class],
                    ]],
                ]],
            ]],
        ], ['groups' => [['details' => ['entries' => [['state' => 'published']]]]]]);

        $field = $page->groups()->toStructure()->first()
            ->details()->toObject()
            ->entries()->toStructure()->first()
            ->state();

        expect($field->toCase())->toBe(Status::Published);
    });

    it('resolves extended field blueprints', function () {
        Kirby::instance()->extend([
            'blueprints' => ['fields/state' => ['type' => 'enum', 'enum' => Status::class]],
        ]);

        $page = enumPage([
            'details' => ['type' => 'object', 'fields' => ['state' => 'fields/state']],
        ], ['details' => ['state' => 'published']]);

        expect($page->details()->toObject()->state()->toCase())->toBe(Status::Published);
    });

    it('prefers a top level field over a nested one with the same name', function () {
        $page = enumPage([
            'state' => ['type' => 'enum', 'enum' => StatusPlain::class],
            'details' => ['type' => 'object', 'fields' => ['state' => ['type' => 'enum', 'enum' => Status::class]]],
        ], ['state' => 'Published']);

        expect($page->state()->toCase())->toBe(StatusPlain::Published);
    });

    it('returns null for empty nested values', function () {
        $page = enumPage([
            'details' => ['type' => 'object', 'fields' => ['state' => ['type' => 'enum', 'enum' => Status::class]]],
        ], ['details' => ['state' => '']]);

        expect($page->details()->toObject()->state()->toCase())->toBeNull();
    });

    it('returns the enum case inside blocks and layouts', function (string $type) {
        $blocks = [['id' => 'block', 'type' => 'notice', 'content' => ['state' => 'published']]];
        $content = $type === 'blocks'
            ? $blocks
            : [['id' => 'layout', 'columns' => [['width' => '1/1', 'blocks' => $blocks]]]];

        $page = enumPage([
            'body' => [
                'type' => $type,
                'fieldsets' => [
                    'notice' => ['tabs' => ['settings' => ['fields' => ['state' => ['type' => 'enum', 'enum' => Status::class]]]]],
                ],
            ],
        ], ['body' => json_encode($content)]);

        $block = $type === 'blocks'
            ? $page->body()->toBlocks()->first()
            : $page->body()->toLayouts()->first()->columns()->first()->blocks()->first();

        expect($block->state()->toCase())->toBe(Status::Published);
    })->with(['blocks', 'layout']);

    it('returns the enum case of layout settings', function () {
        $page = enumPage([
            'body' => [
                'type' => 'layout',
                'settings' => ['fields' => ['level' => ['type' => 'enum', 'enum' => Status::class]]],
            ],
        ], ['body' => json_encode([['id' => 'layout', 'attrs' => ['level' => 'published'], 'columns' => []]])]);

        expect($page->body()->toLayouts()->first()->level()->toCase())->toBe(Status::Published);
    });

    it('returns the enum case of blocks from the blocks.fieldsets option', function () {
        App(options: ['blocks.fieldsets' => ['text', 'notice']]);

        Kirby::instance()->extend([
            'blueprints' => ['blocks/notice' => ['fields' => ['level' => ['type' => 'enum', 'enum' => Status::class]]]],
        ]);

        $page = enumPage(['body' => ['type' => 'blocks']], [
            'body' => json_encode([['id' => 'block', 'type' => 'notice', 'content' => ['level' => 'published']]]),
        ]);

        expect($page->body()->toBlocks()->first()->level()->toCase())->toBe(Status::Published);
    });

    it('handles blocks that reference themselves', function () {
        Kirby::instance()->extend([
            'blueprints' => ['blocks/branch' => [
                'fields' => [
                    'children' => ['type' => 'blocks', 'fieldsets' => ['branch']],
                    'state' => ['type' => 'enum', 'enum' => Status::class],
                ],
            ]],
        ]);

        $children = json_encode([['type' => 'branch', 'content' => ['state' => 'published']]]);
        $page = enumPage([
            'tree' => ['type' => 'blocks', 'fieldsets' => ['branch' => 'blocks/branch']],
        ], ['tree' => json_encode([['type' => 'branch', 'content' => ['children' => $children]]])]);

        $field = $page->tree()->toBlocks()->first()->children()->toBlocks()->first()->state();

        expect($field->toCase())->toBe(Status::Published);
    });
});
