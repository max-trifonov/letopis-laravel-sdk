<?php

namespace Letopis\Laravel\Tests\Unit;

use Letopis\Laravel\Data\Change;
use PHPUnit\Framework\TestCase;

class ChangeTest extends TestCase
{
    public function test_add_serializes_correctly(): void
    {
        $c = Change::add('tags.0', 'vip');
        $this->assertSame(['path' => 'tags.0', 'op' => 'add', 'new' => 'vip'], $c->toArray());
    }

    public function test_change_serializes_correctly(): void
    {
        $c = Change::change('amount', 100, 250);
        $this->assertSame(['path' => 'amount', 'op' => 'change', 'old' => 100, 'new' => 250], $c->toArray());
    }

    public function test_remove_omits_new(): void
    {
        $c = Change::remove('items.2', ['sku' => 'X1']);
        $arr = $c->toArray();
        $this->assertArrayNotHasKey('new', $arr);
        $this->assertSame(['sku' => 'X1'], $arr['old']);
    }
}
