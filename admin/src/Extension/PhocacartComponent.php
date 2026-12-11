<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\Extension;



\defined('_JEXEC') or die;

use Joomla\CMS\Categories\CategoryInterface;
use Joomla\CMS\Categories\CategoryNode;
use Joomla\CMS\Categories\CategoryServiceInterface;
use Joomla\CMS\Component\Router\RouterServiceInterface;
use Joomla\CMS\Component\Router\RouterServiceTrait;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Event\Model\AfterSaveEvent;
use Joomla\CMS\Event\Model\PrepareDataEvent;
use Joomla\CMS\Event\Plugin\System\Schemaorg\BeforeCompileHeadEvent;
use Joomla\CMS\Event\Plugin\System\Schemaorg\PrepareSaveEvent;
use Joomla\CMS\Extension\BootableExtensionInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\HTML\HTMLRegistryAwareTrait;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Schemaorg\SchemaorgServiceInterface;
use Joomla\CMS\Version;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Event\Event;
use Joomla\Registry\Registry;
use Phoca\Component\Phocacart\Administrator\Category\Category as PhocaCategory;
use Phoca\Component\Phocacart\Administrator\Schemaorg\Schema;
use Phoca\Component\Phocacart\Administrator\Service\Html\HTMLService;
use Psr\Container\ContainerInterface;

class PhocacartComponent extends MVCComponent implements
    BootableExtensionInterface,
    RouterServiceInterface,
    CategoryServiceInterface,
    SchemaorgServiceInterface
{
    use HTMLRegistryAwareTrait;
    use RouterServiceTrait;

    public function __construct(ComponentDispatcherFactoryInterface $dispatcherFactory)
    {
        parent::__construct($dispatcherFactory);

        $dispatcher = Factory::getApplication()->getDispatcher();
        $dispatcher->addListener('onContentPrepareForm', [$this, 'onContentPrepareForm']);
        if (Version::MAJOR_VERSION >= 5) {
            $dispatcher->addListener('onSchemaBeforeCompileHead', [$this, 'onSchemaBeforeCompileHead']);
            //$dispatcher->addListener('onContentPrepareData', [$this, 'onContentPrepareData']);
            //$dispatcher->addListener('onSchemaPrepareSave', [$this, 'onSchemaPrepareSave']);
            //$dispatcher->addListener('onContentAfterSave', [$this, 'onContentAfterSave']);
        }
    }

    public function boot(ContainerInterface $container)
    {
        $this->getRegistry()->register('phocacartadministrator', new HTMLService);

        if (Factory::getApplication()->isClient('administrator')) {
            Form::addFieldPath(JPATH_ADMINISTRATOR . '/components/com_phocacart/src/Field');
            FormHelper::addFieldPrefix('Phoca\\Component\\Phocacart\\Administrator\\Field');
        } else {
            Form::addFieldPath(JPATH_SITE . '/components/com_phocacart/src/Field');
            FormHelper::addFieldPrefix('Phoca\\Component\\Phocacart\\Site\\Field');
        }
    }

    public function getCategory(array $options = [], $section = ''): CategoryInterface
    {
        $app     = Factory::getApplication();
        $option  = $app->getInput()->get('option', '', 'string');
        $context = $app->getInput()->get('context', '', 'string');
        if ($option == 'com_fields' && ($context == 'com_phocacart.item' || $context == 'com_phocacart.item')) {
            $document = $app->getDocument();
            $document->addCustomTag('<style type="text/css"> table#fieldList tr th[scope=row] div div:nth-child(3) { display:none } </style>');
        }

        return new class() implements CategoryInterface {
            public function getExtension(): string
            {
                return 'com_phocacart';
            }

            public function get($id = 'root', $forceload = false)
            {
                $node = new CategoryNode();
                $node->addChild(new CategoryNode());

                return $node;
            }
        };
    }

    public function countItems(array $items, string $section) {}

    public function prepareForm(Form $form, $data) {}

    public function onContentPrepareForm(Event $event)
    {
        /** @var Form $form */
        $form = $event->getArgument(0);
        if ($form->getName() === 'com_fields.field.com_phocacart.item' || $form->getName() === 'com_fields.field.com_phocacart.item') {
            Form::addFieldPath(JPATH_ADMINISTRATOR . '/components/com_phocacart/src/Field');
            FormHelper::addFieldPrefix('Phoca\\Component\\Phocacart\\Administrator\\Field');
            $form->setFieldAttribute('assigned_cat_ids', 'type', 'PhocacartCategory');
            $form->loadFile(JPATH_ADMINISTRATOR . '/components/com_phocacart/forms/com_fields.xml');
        }
    }

    public function getSchemaorgContexts(): array
    {
        /** @var CMSWebApplicationInterface $app */
$app = Factory::getApplication();
        $app->getLanguage()->load('com_phocacart', JPATH_ADMINISTRATOR);

        return [
                'com_phocacart.item' => Text::_('COM_PHOCACART_SCHEMAORG_PRODUCT'),
            ];

       /* if ($app->isClient('site')) {
            return [
                'com_phocacart.item' => Text::_('COM_PHOCACART_SCHEMAORG_PRODUCT'),
            ];
        }

        return [
            'com_phocacart.item' => Text::_('COM_PHOCACART_SCHEMAORG_PRODUCT'),
            'com_phocacart.item'          => Text::_('COM_PHOCACART_SCHEMAORG_PRODUCT'),
        ];*/
    }

    public function onSchemaBeforeCompileHead(BeforeCompileHeadEvent $event): void
    {
        if (!Factory::getApplication()->isClient('site')) {
            return;
        }

        Schema::injectProductSchema($event->getContext(), $event->getSchema());
    }
/*
    public function onSchemaPrepareSave(PrepareSaveEvent $event): void
    {
        if (!Factory::getApplication()->isClient('administrator') || !in_array($event->getContext(), ['com_phocacart.item', 'com_phocacart.item'], true)) {
            return;
        }

        $subject = $event->getArgument('subject');
        $subject->context = 'com_phocacart.item';

        /** @var DatabaseInterface $db *//*
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select('id')
            ->from($db->quoteName('#__schemaorg'))
            ->where($db->quoteName('itemId') . '= :itemId')
            ->bind(':itemId', $subject->itemId, ParameterType::INTEGER)
            ->where($db->quoteName('context') . '= :context')
            ->bind(':context', $subject->context, ParameterType::STRING);
        $db->setQuery($query);
        $subject->id = $db->loadResult();
    }

    public function onContentAfterSave(AfterSaveEvent $event): void
    {
        if (!Factory::getApplication()->isClient('administrator') || !in_array($event->getContext(), ['com_phocacart.item', 'com_phocacart.item'], true)) {
            return;
        }

        $context = 'com_phocacart.item';
        $table   = $event->getItem();
        $data    = $event->getData();
        /** @var DatabaseInterface $db *//*
        $db = Factory::getContainer()->get(DatabaseInterface::class);

        $itemId = (int) $table->id;

        if (empty($data['schema']) || empty($data['schema']['schemaType']) || $data['schema']['schemaType'] === 'None') {
            $query = $db->getQuery(true)
                ->delete($db->quoteName('#__schemaorg'))
                ->where($db->quoteName('itemId') . '= :itemId')
                ->bind(':itemId', $itemId, ParameterType::INTEGER)
                ->where($db->quoteName('context') . '= :context')
                ->bind(':context', $context, ParameterType::STRING);

            $db->setQuery($query)->execute();
        }
    }
/*
    public function onContentPrepareData(PrepareDataEvent $event): void
    {
        $context = $event->getContext();

        if (!Factory::getApplication()->isClient('administrator') || !in_array($context, ['com_phocacart.item', 'com_phocacart.item'], true)) {
            return;
        }

        /** @var DatabaseInterface $db *//*
        $db = Factory::getContainer()->get(DatabaseInterface::class);

        $data = (object)$event->getData();
        if ($data->id ?? 0) {
            $context = 'com_phocacart.item';
            $query = $db->getQuery(true)
                ->select('*')
                ->from($db->quoteName('#__schemaorg'))
                ->where($db->quoteName('itemId') . '= :itemId')
                ->bind(':itemId', $data->id, ParameterType::INTEGER)
                ->where($db->quoteName('context') . '= :context')
                ->bind(':context', $context, ParameterType::STRING);

            $results = $db->setQuery($query)->loadAssoc();

            if (empty($results)) {
                return;
            }

            $schemaType                 = $results['schemaType'];
            $data->schema['schemaType'] = $schemaType;

            $schema = new Registry($results['schema']);
            $data->schema[$schemaType] = $schema->toArray();
        }

        $dispatcher = Factory::getApplication()->getDispatcher();
        $event      = new \Joomla\CMS\Event\Plugin\System\Schemaorg\PrepareDataEvent('onSchemaPrepareData', [
            'subject' => $data,
            'context' => $context,
        ]);

        PluginHelper::importPlugin('schemaorg', null, true, $dispatcher);
        $dispatcher->dispatch('onSchemaPrepareData', $event);
    }*/
}
