<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

final class pkg_conectadsInstallerScript
{
    public function postflight(string $type, $parent): void
    {
        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $query = $db->getQuery(true)
                ->update($db->quoteName('#__extensions'))
                ->set($db->quoteName('enabled') . ' = 1')
                ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                ->where($db->quoteName('folder') . ' = ' . $db->quote('system'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('conectadsshare'));
            $db->setQuery($query)->execute();
        } catch (\Throwable $e) {
            // La instalación puede continuar; el plugin podrá activarse manualmente.
        }
    }
}
