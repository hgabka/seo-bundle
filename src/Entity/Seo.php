<?php

namespace Hgabka\SeoBundle\Entity;

use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping as ORM;
use Hgabka\MediaBundle\Entity\Media;
use Hgabka\SeoBundle\Form\SeoType;
use Hgabka\SeoBundle\Repository\SeoRepository;
use Hgabka\UtilsBundle\Entity\EntityInterface;
use Hgabka\UtilsBundle\Helper\ClassLookup;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Seo metadata for entities.
 *
 * @ORM\Entity(repositoryClass="Hgabka\SeoBundle\Repository\SeoRepository")
 *
 * @ORM\Table(name="hg_seo_seo", indexes={@ORM\Index(name="idx_seo_lookup", columns={"ref_id", "ref_entity_name"})})
 *
 * @ORM\ChangeTrackingPolicy("DEFERRED_EXPLICIT")
 */
#[ORM\Entity(repositoryClass: SeoRepository::class)]
#[ORM\Table(name: 'hg_seo_seo')]
#[ORM\Index(name: 'idx_seo_lookup', columns: ['ref_id', 'ref_entity_name'])]
#[ORM\ChangeTrackingPolicy('DEFERRED_EXPLICIT')]
class Seo
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    protected ?int $id = null;

    #[ORM\Column(name: 'meta_title', type: 'string', nullable: true)]
    #[Assert\Length(max: 65)]
    protected ?string $metaTitle = null;

    #[ORM\Column(name: 'meta_description', type: 'text', nullable: true)]
    #[Assert\Length(max: 155)]
    protected ?string $metaDescription = null;

    #[ORM\Column(name: 'meta_author', type: 'string', nullable: true)]
    protected ?string $metaAuthor = null;

    #[ORM\Column(name: 'meta_robots', type: 'string', nullable: true)]
    protected ?string $metaRobots = null;

    #[ORM\Column(name: 'og_type', type: 'string', nullable: true)]
    protected ?string $ogType = null;

    #[ORM\Column(name: 'og_title', type: 'string', nullable: true)]
    protected ?string $ogTitle = null;

    #[ORM\Column(name: 'og_description', type: 'text', nullable: true)]
    protected ?string $ogDescription = null;

    #[ORM\ManyToOne(targetEntity: Media::class)]
    #[ORM\JoinColumn(name: 'og_image_id', referencedColumnName: 'id')]
    protected ?Media $ogImage = null;

    #[ORM\Column(name: 'extra_metadata', type: 'text', nullable: true)]
    protected ?string $extraMetadata = null;

    #[ORM\Column(name: 'ref_id', type: 'integer', nullable: true)]
    protected ?int $refId = null;

    #[ORM\Column(name: 'ref_entity_name', type: 'string', nullable: true)]
    protected ?string $refEntityName = null;

    #[ORM\Column(name: 'og_url', type: 'string', nullable: true)]
    protected ?string $ogUrl = null;

    #[ORM\Column(name: 'og_article_author', type: 'string', length: 100, nullable: true)]
    protected ?string $ogArticleAuthor = null;

    #[ORM\Column(name: 'og_article_publisher', type: 'string', length: 100, nullable: true)]
    protected ?string $ogArticlePublisher = null;

    #[ORM\Column(name: 'og_article_section', type: 'string', length: 100, nullable: true)]
    protected ?string $ogArticleSection = null;

    #[ORM\Column(name: 'twitter_title', type: 'string', length: 255, nullable: true)]
    protected ?string $twitterTitle = null;

    #[ORM\Column(name: 'twitter_description', type: 'text', nullable: true)]
    protected ?string $twitterDescription = null;

    #[ORM\Column(name: 'twitter_site', type: 'string', length: 255, nullable: true)]
    protected ?string $twitterSite = null;

    #[ORM\Column(name: 'twitter_creator', type: 'string', length: 255, nullable: true)]
    protected ?string $twitterCreator = null;

    #[ORM\ManyToOne(targetEntity: Media::class)]
    #[ORM\JoinColumn(name: 'twitter_image_id', referencedColumnName: 'id')]
    protected ?Media $twitterImage = null;

    public function __toString(): string
    {
        return 'hg_seo.admin.label.seo';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): static
    {
        $this->id = $id;

        return $this;
    }

    /**
     * @return Seo
     */
    public function setOgUrl(?string $url): static
    {
        $this->ogUrl = $url;

        return $this;
    }

    public function getOgUrl(): ?string
    {
        return $this->ogUrl;
    }

    public function getMetaTitle(): ?string
    {
        return $this->metaTitle;
    }

    /**
     * @return string
     */
    public function setMetaTitle(?string $title): static
    {
        $this->metaTitle = $title;

        return $this;
    }

    public function getMetaAuthor(): ?string
    {
        return $this->metaAuthor;
    }

    /**
     * @return Seo
     */
    public function setMetaAuthor(?string $meta): static
    {
        $this->metaAuthor = $meta;

        return $this;
    }

    public function getMetaDescription(): ?string
    {
        return $this->metaDescription;
    }

    /**
     * @return Seo
     */
    public function setMetaDescription(?string $meta): static
    {
        $this->metaDescription = $meta;

        return $this;
    }

    public function getMetaRobots(): ?string
    {
        return $this->metaRobots;
    }

    /**
     * @return Seo
     */
    public function setMetaRobots(?string $meta): static
    {
        $this->metaRobots = $meta;

        return $this;
    }

    public function getExtraMetadata(): ?string
    {
        return $this->extraMetadata;
    }

    /**
     * @return Seo
     */
    public function setExtraMetadata(?string $extraMetadata): static
    {
        $this->extraMetadata = $extraMetadata;

        return $this;
    }

    /**
     * @return Seo
     */
    public function setOgDescription(?string $ogDescription): static
    {
        $this->ogDescription = $ogDescription;

        return $this;
    }

    /**
     * @return mixed
     */
    public function getOgDescription(): ?string
    {
        return $this->ogDescription;
    }

    /**
     * @return Seo
     */
    public function setOgImage(?Media $ogImage = null): static
    {
        $this->ogImage = $ogImage;

        return $this;
    }

    /**
     * @return mixed
     */
    public function getOgImage(): ?Media
    {
        return $this->ogImage;
    }

    /**
     * @return Seo
     */
    public function setOgTitle(?string $ogTitle): static
    {
        $this->ogTitle = $ogTitle;

        return $this;
    }

    /**
     * @return mixed
     */
    public function getOgTitle(): ?string
    {
        return $this->ogTitle;
    }

    /**
     * @return Seo
     */
    public function setOgType(?string $ogType): static
    {
        $this->ogType = $ogType;

        return $this;
    }

    /**
     * @return mixed
     */
    public function getOgType(): ?string
    {
        return $this->ogType;
    }

    /**
     * @return mixed
     */
    public function getOgArticleAuthor(): ?string
    {
        return $this->ogArticleAuthor;
    }

    /**
     * @param mixed $ogArticleAuthor
     */
    public function setOgArticleAuthor(?string $ogArticleAuthor): static
    {
        $this->ogArticleAuthor = $ogArticleAuthor;

        return $this;
    }

    /**
     * @return mixed
     */
    public function getOgArticlePublisher(): ?string
    {
        return $this->ogArticlePublisher;
    }

    /**
     * @param mixed $ogArticlePublisher
     */
    public function setOgArticlePublisher(?string $ogArticlePublisher): static
    {
        $this->ogArticlePublisher = $ogArticlePublisher;

        return $this;
    }

    /**
     * @return mixed
     */
    public function getOgArticleSection(): ?string
    {
        return $this->ogArticleSection;
    }

    /**
     * @param mixed $ogArticleSection
     */
    public function setOgArticleSection(?string $ogArticleSection): static
    {
        $this->ogArticleSection = $ogArticleSection;

        return $this;
    }

    public function getTwitterTitle(): ?string
    {
        return $this->twitterTitle;
    }

    public function setTwitterTitle(?string $twitterTitle): static
    {
        $this->twitterTitle = $twitterTitle;

        return $this;
    }

    public function getTwitterDescription(): ?string
    {
        return $this->twitterDescription;
    }

    public function setTwitterDescription(?string $twitterDescription): static
    {
        $this->twitterDescription = $twitterDescription;

        return $this;
    }

    public function getTwitterSite(): ?string
    {
        return $this->twitterSite;
    }

    public function setTwitterSite(?string $twitterSite): static
    {
        $this->twitterSite = $twitterSite;

        return $this;
    }

    public function getTwitterCreator(): ?string
    {
        return $this->twitterCreator;
    }

    public function setTwitterCreator(?string $twitterCreator): static
    {
        $this->twitterCreator = $twitterCreator;

        return $this;
    }

    public function getTwitterImage(): ?Media
    {
        return $this->twitterImage;
    }

    public function setTwitterImage(?Media $twitterImage): static
    {
        $this->twitterImage = $twitterImage;

        return $this;
    }

    /**
     * Get refId.
     */
    public function getRefId(): ?int
    {
        return $this->refId;
    }

    /**
     * Get reference entity name.
     */
    public function getRefEntityName(): ?string
    {
        return $this->refEntityName;
    }

    /**
     * @param AbstractEntity $entity
     *
     * @return Seo
     */
    public function setRef(?EntityInterface $entity = null): static
    {
        $this->setRefId($entity ? $entity->getId() : null);
        $this->setRefEntityName($entity ? ClassLookup::getClass($entity) : null);

        return $this;
    }

    /**
     * @return AbstractEntity
     */
    public function getRef(EntityManager $em): mixed
    {
        return $em->getRepository($this->getRefEntityName())->find($this->getRefId());
    }

    public function getDefaultAdminType(): string
    {
        return SeoType::class;
    }

    /**
     * Set refId.
     */
    protected function setRefId(?int $refId): self
    {
        $this->refId = $refId;

        return $this;
    }

    /**
     * Set reference entity name.
     */
    protected function setRefEntityName(?string $refEntityName): self
    {
        $this->refEntityName = $refEntityName;

        return $this;
    }
}
