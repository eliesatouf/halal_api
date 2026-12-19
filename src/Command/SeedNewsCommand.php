<?php
// src/Command/SeedNewsCommand.php

namespace App\Command;

use App\Entity\NewsPost;
use App\Repository\NewsPostRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:seed-news',
    description: 'Seed initial news posts (idempotent — skips existing slugs)',
)]
class SeedNewsCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private NewsPostRepository $repo,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $posts = [
            [
                'slug' => 'save-the-date',
                'title' => 'Save the date: December 1–3, 2026',
                'excerpt' => 'The Makati Halal Expo 2026 takes place December 1–3 at Ayala Malls Circuit. Mark your calendars — free public entry.',
                'body' => "The Makati Halal Expo 2026 will take place **December 1–3, 2026** at **Ayala Malls Circuit, Makati City**.\n\nFree public entry. Come explore Halal-friendly destinations, taste global and Filipino Halal cuisine, and connect with embassies, hotels, tour operators, MSMEs, and investors from across the Philippines and the world.\n\nMark your calendars — we look forward to welcoming you.",
                'imageUrl' => '/makati.jpg',
                'tag' => 'announcement',
                'published' => true,
                'publishedOn' => new \DateTime('2026-11-01 09:00:00'),
            ],
        ];

        $created = 0;
        $skipped = 0;

        foreach ($posts as $data) {
            $existing = $this->repo->findOneBy(['slug' => $data['slug']]);
            if ($existing) {
                $skipped++;
                continue;
            }

            $post = new NewsPost();
            $post->setSlug($data['slug']);
            $post->setTitle($data['title']);
            $post->setExcerpt($data['excerpt']);
            $post->setBody($data['body']);
            $post->setImageUrl($data['imageUrl']);
            $post->setTag($data['tag']);
            $post->setPublished($data['published']);
            $post->setPublishedOn($data['publishedOn']);

            $this->em->persist($post);
            $created++;
        }

        $this->em->flush();

        $io->success([
            sprintf('%d posts created', $created),
            sprintf('%d posts skipped (already exist)', $skipped),
            sprintf('Total posts now: %d', $this->repo->count([])),
        ]);

        return Command::SUCCESS;
    }
}