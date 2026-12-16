<?php declare(strict_types=1);

namespace OCA\SfxonItam\Command;

use OCA\SfxonItam\Service\PermissionService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Emergency path. Removing the last superadmin resets the system to "not configured":
 * Nextcloud admins have full access again and can define new superadmins in the UI.
 */
class SuperadminRemove extends Command
{
    public function __construct(private PermissionService $permissionService)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('sfxonitam:superadmin:remove')
            ->setDescription('Removes a superadmin of IT Assets (removing the last one resets the rights system)')
            ->addArgument('uid', InputArgument::REQUIRED, 'Nextcloud user id');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $uid = (string)$input->getArgument('uid');
        $superadmins = $this->permissionService->getSuperadmins();

        if (!in_array($uid, $superadmins, true)) {
            $output->writeln('<error>User is not a superadmin.</error>');
            return Command::FAILURE;
        }

        $remaining = array_values(array_filter($superadmins, static fn (string $s): bool => $s !== $uid));
        $this->permissionService->setSuperadmins($remaining);
        $output->writeln('<info>' . $uid . ' is no superadmin anymore.</info>');

        if ($remaining === []) {
            $output->writeln('No superadmin left: the rights system is not configured now (Nextcloud admins have full access).');
        }

        return Command::SUCCESS;
    }
}
