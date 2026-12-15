<?php

namespace Deron\CodeIgniterKeycloak\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * php spark keycloak:import-users [--dry-run]
 *
 * Copy this app's users into Keycloak with their password hashes, right after deploying
 * the Keycloak version and before people sign in through Keycloak. The rule is in
 * deron/keycloak-php's UserImporter.
 */
class ImportUsers extends BaseCommand
{
    protected $group = 'Keycloak';

    protected $name = 'keycloak:import-users';

    protected $description = 'Copy local users and their password hashes into Keycloak';

    protected $options = ['--dry-run' => 'Show what would change without changing Keycloak'];

    public function run(array $params)
    {
        $dryRun = array_key_exists('dry-run', $params) || CLI::getOption('dry-run') !== null;

        CLI::table(service('keycloak')->importer()->run($dryRun), ['User', 'Result']);

        return EXIT_SUCCESS;
    }
}
