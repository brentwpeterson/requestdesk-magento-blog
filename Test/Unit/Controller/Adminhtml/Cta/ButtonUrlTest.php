<?php
declare(strict_types=1);

namespace RequestDesk\Blog\Test\Unit\Controller\Adminhtml\Cta;

use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;
use RequestDesk\Blog\Controller\Adminhtml\Cta\Save;

final class ButtonUrlTest extends TestCase
{
    public function testSchemaAndFormUseMagentoVarcharLimit(): void
    {
        $root = dirname(__DIR__, 5);
        $schema = simplexml_load_file($root . '/etc/db_schema.xml');
        $form = simplexml_load_file($root . '/view/adminhtml/ui_component/requestdesk_blog_cta_form.xml');
        $column = $schema->xpath('//table[@name="requestdesk_blog_cta"]/column[@name="button_url"]');
        $rule = $form->xpath('//field[@name="button_url"]//rule[@name="max_text_length"]');
        self::assertSame('1024', (string) $column[0]['length']);
        self::assertSame('1024', (string) $rule[0]);
    }

    public function testSaveAcceptsLimitAndRejectsLongerLinks(): void
    {
        $controller = new \ReflectionClass(Save::class);
        $save = $controller->newInstanceWithoutConstructor();
        $read = $controller->getMethod('readFields');
        $data = [
            'name' => 'Test', 'heading' => 'Test', 'button_label' => 'Read',
            'button_url' => '/' . str_repeat('a', 1023),
            'applies_to' => 'all', 'placement' => 'end',
        ];
        self::assertSame($data['button_url'], $read->invoke($save, $data)['button_url']);
        $data['button_url'] .= 'b';
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('1024');
        $read->invoke($save, $data);
    }
}
