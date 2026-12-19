<?php
// src/Command/SeedHomepageCommand.php

namespace App\Command;

use App\Entity\HomepageBlock;
use App\Repository\HomepageBlockRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:seed-homepage',
    description: 'Seed homepage CMS blocks from current hardcoded content',
)]
class SeedHomepageCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private HomepageBlockRepository $repo,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'force',
            null,
            InputOption::VALUE_NONE,
            'Delete all existing homepage blocks before seeding (dev only)'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $force = (bool) $input->getOption('force');

        if ($force) {
            $io->warning('--force: deleting ALL existing homepage blocks');
            $existing = $this->repo->findAll();
            foreach ($existing as $block) {
                $this->em->remove($block);
            }
            $this->em->flush();
            $io->success(sprintf('Deleted %d existing blocks', count($existing)));
        }

        $blocks = $this->getSeedData();
        $created = 0;
        $skipped = 0;

        foreach ($blocks as $data) {
            $exists = $this->repo->findOneBy([
                'section' => $data['section'],
                'title' => $data['title'],
            ]);

            if ($exists) {
                $skipped++;
                continue;
            }

            $block = new HomepageBlock();
            $block->setSection($data['section']);
            $block->setTitle($data['title']);
            $block->setSubtitle($data['subtitle'] ?? null);
            $block->setIcon($data['icon'] ?? null);
            $block->setImageUrl($data['imageUrl'] ?? null);
            $block->setCtaLabel($data['ctaLabel'] ?? null);
            $block->setCtaHref($data['ctaHref'] ?? null);
            $block->setCta2Label($data['cta2Label'] ?? null);
            $block->setCta2Href($data['cta2Href'] ?? null);
            $block->setSortOrder($data['sortOrder']);
            $block->setPublished($data['published'] ?? true);

            $this->em->persist($block);
            $created++;
        }

        $this->em->flush();

        $io->success([
            sprintf('%d blocks created', $created),
            sprintf('%d blocks skipped (already exist)', $skipped),
            sprintf('Total blocks now: %d', $this->repo->count([])),
        ]);

        return Command::SUCCESS;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getSeedData(): array
    {
        return [
            // ---- HERO (1 block) ----
            [
                'section' => HomepageBlock::SECTION_HERO,
                'title' => 'Halal for All',
                'subtitle' => 'Discover destinations. Experience cultures. Taste the world.',
                'imageUrl' => '/hero-arch.jpg',
                'ctaLabel' => 'Plan Your Visit',
                'ctaHref' => '/visit',
                'cta2Label' => 'Exhibit With Us',
                'cta2Href' => '/exhibit',
                'sortOrder' => 0,
                'published' => true,
            ],

            // ---- PILLARS (3 blocks) ----
            [
                'section' => HomepageBlock::SECTION_PILLAR,
                'title' => 'Discover',
                'subtitle' => 'Explore Halal-friendly destinations across the Philippines and the world.',
                'icon' => 'public',
                'imageUrl' => '/discover.jpg',
                'sortOrder' => 1,
            ],
            [
                'section' => HomepageBlock::SECTION_PILLAR,
                'title' => 'Experience',
                'subtitle' => 'Celebrate cultures, food, and hospitality in one vibrant space.',
                'icon' => 'restaurant',
                'imageUrl' => '/experience.jpg',
                'sortOrder' => 2,
            ],
            [
                'section' => HomepageBlock::SECTION_PILLAR,
                'title' => 'Taste',
                'subtitle' => 'Savor global and Filipino Halal cuisine — crafted for everyone.',
                'icon' => 'storefront',
                'imageUrl' => '/taste.jpg',
                'sortOrder' => 3,
            ],

            // ---- EXPO COMPONENTS (8 blocks, from components.js) ----
            [
                'section' => HomepageBlock::SECTION_COMPONENT,
                'title' => 'World Halal Destinations',
                'subtitle' => 'Country pavilions from embassies and international travel partners. See, experience, taste, connect, book.',
                'icon' => 'public',
                'imageUrl' => '/explore.jpg',
                'ctaHref' => '/program#destinations',
                'sortOrder' => 1,
            ],
            [
                'section' => HomepageBlock::SECTION_COMPONENT,
                'title' => 'Travel Marketplace',
                'subtitle' => 'Book domestic and international Halal-friendly packages from PHILTOA agencies and tour operators.',
                'icon' => 'confirmation_number',
                'imageUrl' => '/market_place.jpg',
                'ctaHref' => '/program#travel-marketplace',
                'sortOrder' => 2,
            ],
            [
                'section' => HomepageBlock::SECTION_COMPONENT,
                'title' => 'Explore Halal Philippines',
                'subtitle' => 'Destinations from Luzon, Visayas, and Mindanao — Halal-friendly hotels, resorts, and attractions.',
                'icon' => 'map',
                'imageUrl' => '/explore_halal.jpg',
                'ctaHref' => '/program#philippines',
                'sortOrder' => 3,
            ],
            [
                'section' => HomepageBlock::SECTION_COMPONENT,
                'title' => 'Experience Makati',
                'subtitle' => "Discover Makati's hotels, restaurants, malls, and urban attractions as a Halal-friendly city.",
                'icon' => 'location_city',
                'imageUrl' => '/makati.jpg',
                'ctaHref' => '/program#makati',
                'sortOrder' => 4,
            ],
            [
                'section' => HomepageBlock::SECTION_COMPONENT,
                'title' => 'Flavors of Halal',
                'subtitle' => "A global and Philippine culinary showcase. You don't have to be Muslim to enjoy Halal food.",
                'icon' => 'restaurant',
                'imageUrl' => '/flavors.jpg',
                'ctaHref' => '/program#flavors',
                'sortOrder' => 5,
            ],
            [
                'section' => HomepageBlock::SECTION_COMPONENT,
                'title' => 'Halal MSME Marketplace',
                'subtitle' => 'Beyond tourism and food: cosmetics, modest fashion, wellness, packaging, logistics, and more.',
                'icon' => 'storefront',
                'imageUrl' => '/msmes.jpg',
                'ctaHref' => '/program#msme',
                'sortOrder' => 6,
            ],
            [
                'section' => HomepageBlock::SECTION_COMPONENT,
                'title' => 'Halal Tourism Business Forum',
                'subtitle' => 'Knowledge exchange on the global Muslim travel market and Halal-friendly tourism development.',
                'icon' => 'campaign',
                'imageUrl' => '/business_form.jpg',
                'ctaHref' => '/program#forum',
                'sortOrder' => 7,
            ],
            [
                'section' => HomepageBlock::SECTION_COMPONENT,
                'title' => 'B2B Tourism & Business Matching',
                'subtitle' => 'Pre-scheduled meetings connecting embassies, hotels, tour operators, MSMEs, and investors.',
                'icon' => 'handshake',
                'imageUrl' => '/business.jpg',
                'ctaHref' => '/program#b2b',
                'sortOrder' => 8,
            ],
            // ---- PILLARS HEADING (1 block) ----
            [
                'section' => HomepageBlock::SECTION_PILLARS_HEADING,
                'title' => 'Halal is for Muslims. Its benefits are for everyone.',
                'subtitle' => 'Halal represents cleanliness, safety, quality, integrity, and trust — values that appeal to all. The expo breaks the niche and mainstreams the market.',
                'ctaLabel' => 'What is Halal for All?',
                'sortOrder' => 0,
            ],

            // ---- COMPONENTS HEADING (1 block) ----
            [
                'section' => HomepageBlock::SECTION_COMPONENTS_HEADING,
                'title' => 'Eight experiences. One marketplace.',
                'subtitle' => null,
                'ctaLabel' => 'What to expect',
                'sortOrder' => 0,
            ],
        ];
    }
}