<?php declare(strict_types=1);

namespace OCA\SfxonItam\Command;

use OCA\SfxonItam\Service\PermissionService;
use OCP\IUserManager;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class SuperadminAdd extends Command
{
    public function __construct(private PermissionService $permissionService, private IUserManager $userManager)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('sfxonitam:superadmin:add')
            ->setDescription('Adds a superadmin of IT Assets (full access, manages the rights system)')
            ->addArgument('uid', InputArgument::REQUIRED, 'Nextcloud user id');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $user = $this->userManager->get((string)$input->getArgument('uid'));

        if ($user === null) {
            $output->writeln('<error>User not found.</error>');
            return Command::FAILURE;
        }

        $superadmins = $this->permissionService->getSuperadmins();

        if (in_array($user->getUID(), $superadmins, true)) {
            $output->writeln('User is already a superadmin.');
            return Command::SUCCESS;
        }

        $this->permissionService->setSuperadmins([...$superadmins, $user->getUID()]);
        $output->writeln('<info>' . $user->getUID() . ' is now a superadmin.</info>');

        return Command::SUCCESS;
    }
}
