<?php
/**
 * RequestDesk Blog - Import Podcasts Command
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

// phpcs:disable Generic.Files.LineLength.TooLong

namespace RequestDesk\Blog\Console\Command;

use RequestDesk\Blog\Model\Podcast\Importer;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class ImportPodcastsCommand extends Command
{
    private const OPT_CATEGORY = 'category';
    private const OPT_DRY_RUN = 'dry-run';

    /**
     * @param Importer $importer
     */
    public function __construct(
        private readonly Importer $importer
    ) {
        parent::__construct();
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $this->setName('requestdesk:blog:import-podcasts');
        $this->setDescription('Turn the posts of a blog category into podcast episodes. Addresses and text stay as they are.');
        $this->addOption(
            self::OPT_CATEGORY,
            null,
            InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
            'Blog category id and show name, such as "10:Recent Interviews". Repeat it, in page order'
        );
        $this->addOption(self::OPT_DRY_RUN, null, InputOption::VALUE_NONE, 'Report without changing anything');
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dryRun = (bool) $input->getOption(self::OPT_DRY_RUN);
        $pairs = [];
        foreach ((array) $input->getOption(self::OPT_CATEGORY) as $value) {
            if (!preg_match('/^(\d+):\s*(\S.*)$/', (string) $value, $match)) {
                $output->writeln(sprintf('<error>"%s" is not an id and a name, such as "10:Recent Interviews".</error>', $value));
                return Command::FAILURE;
            }
            $pairs[] = [(int) $match[1], trim($match[2])];
        }
        if ($pairs === []) {
            $output->writeln('<error>Name at least one --category.</error>');
            return Command::FAILURE;
        }

        $new = 0;
        foreach ($pairs as $index => [$categoryId, $showName]) {
            $rows = $this->importer->import($categoryId, $showName, ($index + 1) * 10, $dryRun);
            $output->writeln(sprintf('<info>%s: %d post(s) in category %d</info>', $showName, count($rows), $categoryId));
            foreach ($rows as $row) {
                $new += (int) $row['is_new'];
                $output->writeln(sprintf(
                    '  %s #%d  season %s  episode %s  video %s  %s',
                    $row['is_new'] ? 'new    ' : 'already',
                    $row['post_id'],
                    $row['season'] ?? '-',
                    $row['episode_number'] ?? '-',
                    $row['video_url'] !== null ? 'yes' : 'NO',
                    $row['title']
                ));
            }
        }
        $output->writeln(sprintf($dryRun ? '<info>DRY RUN - %d would become episodes.</info>' : '<info>%d became episodes.</info>', $new));

        return Command::SUCCESS;
    }
}
