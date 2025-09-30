<?php
namespace Murada\ProductListCustom\Block;

use Magento\Catalog\Block\Product\AbstractProduct;
use Magento\Catalog\Block\Product\Context;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Widget\Block\BlockInterface; // required for widgets
use Psr\Log\LoggerInterface;

class CategoryProducts extends AbstractProduct implements BlockInterface
{
    protected $categoryRepository;
    protected $productCollectionFactory;
    protected $logger;

    public function __construct(
        Context $context,
        CategoryRepositoryInterface $categoryRepository,
        CollectionFactory $productCollectionFactory,
        LoggerInterface $logger, // for debugging
        array $data = []
    ) {
        $this->categoryRepository = $categoryRepository;
        $this->productCollectionFactory = $productCollectionFactory;
        $this->logger = $logger;
        parent::__construct($context, $data);
    }

    public function getCategoryId(): ?int
    {
        return $this->hasData('category_id') ? (int)$this->getData('category_id') : null;
    }

    public function getPageSize(): int
    {
        return (int)($this->getData('page_size') ?: 8);
    }

    public function getProducts()
    {
        $categoryId = $this->getCategoryId();
        if (!$categoryId) {
            return [];
        }

        try {
            $category = $this->categoryRepository->get($categoryId);
        } catch (\Exception $e) {
            $this->logger->error('Category not found: ' . $e->getMessage());
            return [];
        }

        // Debugging example (instead of echo/exit)
        $this->logger->info('Category loaded', $category->getData());

        $collection = $this->productCollectionFactory->create();
        $collection->addAttributeToSelect(['name', 'price', 'small_image', 'thumbnail', 'url_key'])
            ->addCategoryFilter($category)
            ->addAttributeToFilter('status', 1)
            ->addAttributeToFilter('visibility', ['in' => [2, 3, 4]])
            ->setPageSize($this->getPageSize())
            ->setCurPage(1);

        $this->_eventManager->dispatch(
            'catalog_block_product_list_collection',
            ['collection' => $collection]
        );

        return $collection;
    }
}
