<?php
namespace Circular\Component\Circularchat\Administrator\View\Smartobjects;
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\Database\DatabaseInterface;

final class HtmlView extends BaseHtmlView
{
    public array $profiles = [];
    public ?array $profile = null;
    public array $fabrikLists = [];
    public array $fabrikElements = [];
    public string $fabrikNotice = '';

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();
        $db = Factory::getContainer()->get(DatabaseInterface::class);

        $this->profiles = $db->setQuery(
            $db->getQuery(true)->select('*')->from($db->quoteName('#__circularchat_share_profiles'))
                ->order($db->quoteName('ordering') . ' ASC, ' . $db->quoteName('id') . ' ASC')
        )->loadAssocList();

        $editId = $app->input->getInt('edit');
        if ($editId > 0) {
            $this->profile = $db->setQuery(
                $db->getQuery(true)->select('*')->from($db->quoteName('#__circularchat_share_profiles'))
                    ->where($db->quoteName('id') . ' = ' . $editId)
            )->loadAssoc() ?: null;
        }

        try {
            $listsTable = $db->replacePrefix('#__fabrik_lists');
            $elementsTable = $db->replacePrefix('#__fabrik_elements');
            if (!in_array($listsTable, $db->getTableList(), true) || !in_array($elementsTable, $db->getTableList(), true)) {
                throw new \RuntimeException('No se encontraron las tablas de Fabrik.');
            }
            $this->fabrikLists = $db->setQuery(
                $db->getQuery(true)->select(['id','label','db_table_name','form_id'])->from('#__fabrik_lists')
                    ->where('published = 1')->order('label ASC')
            )->loadAssocList();

            foreach ($this->fabrikLists as $list) {
                $listId = (int) $list['id'];
                $formId = (int) $list['form_id'];

                // Esquema verificado en Fabrik 4.6.3:
                // listas.form_id -> formgroup.form_id -> formgroup.group_id -> elements.group_id.
                // No filtramos por published/state para evitar excluir elementos válidos según
                // el historial de actualización de Fabrik.
                $q = $db->getQuery(true)
                    ->select('DISTINCT ' . implode(', ', [
                        $db->quoteName('e.name', 'name'),
                        $db->quoteName('e.label', 'label'),
                        $db->quoteName('e.id', 'id'),
                        $db->quoteName('e.group_id', 'group_id'),
                    ]))
                    ->from($db->quoteName('#__fabrik_elements', 'e'))
                    ->innerJoin(
                        $db->quoteName('#__fabrik_formgroup', 'fg')
                        . ' ON ' . $db->quoteName('fg.group_id') . ' = ' . $db->quoteName('e.group_id')
                    )
                    ->where($db->quoteName('fg.form_id') . ' = ' . $formId)
                    ->order(
                        $db->quoteName('fg.ordering') . ' ASC, '
                        . $db->quoteName('e.ordering') . ' ASC, '
                        . $db->quoteName('e.id') . ' ASC'
                    );

                $rows = $db->setQuery($q)->loadAssocList();
                $table = (string) $list['db_table_name'];

                $this->fabrikElements[$listId] = array_map(static function (array $row) use ($table): array {
                    $name = trim((string) ($row['name'] ?? ''));
                    $label = trim(strip_tags((string) ($row['label'] ?? '')));

                    return [
                        'value' => $table . '___' . $name,
                        'name' => $name,
                        'label' => $label !== '' ? $label : $name,
                    ];
                }, array_values(array_filter(
                    $rows,
                    static fn(array $row): bool => trim((string) ($row['name'] ?? '')) !== ''
                )));
            }
        } catch (\Throwable $e) {
            $this->fabrikNotice = 'No fue posible leer automáticamente las listas de Fabrik: ' . $e->getMessage();
        }

        parent::display($tpl);
    }
}
