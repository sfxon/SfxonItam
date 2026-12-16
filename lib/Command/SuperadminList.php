<?php declare(strict_types=1);

namespace OCA\SfxonItam\Command;

use OCA\SfxonItam\Service\PermissionService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class SuperadminList extends Command
{
    public function __construct(private PermissionService $permissionService)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('sfxonitam:superadmin:list')->setDescription('Lists the superadmins of IT Assets');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $superadmins = $this->permissionService->getSuperadmins();

        if ($superadmins === []) {
            $output->writeln('No superadmins defined: the rights system is not configured (Nextcloud admins have full access).');
            return Command::SUCCESS;
        }

        foreach ($superadmins as $uid) {
            $output->writeln($uid);
        }

        return Command::SUCCESS;
    }
}
