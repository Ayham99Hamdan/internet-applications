package integration

import (
	"context"
	"testing"

	"inventory-service/internal/models"
	"inventory-service/internal/services"
	"inventory-service/tests/helpers"

	"gorm.io/gorm"
)

func createTestInventory(t *testing.T, db *gorm.DB) uint64 {
	t.Helper()

	item := models.InventoryItem{
		ProductID: 2001,
	}

	if err := db.Create(&item).Error; err != nil {
		t.Fatal(err)
	}

	balance := models.StockBalance{
		InventoryItemID: item.ID,
		QuantityOnHand:  100,
	}

	if err := db.Create(&balance).Error; err != nil {
		t.Fatal(err)
	}

	return item.ID
}

func TestAddStock(t *testing.T) {
	db := helpers.SetupDatabase(t)

	itemID := createTestInventory(t, db)
	service := services.NewStockService(db)

	err := service.AddStock(
		context.Background(),
		itemID,
		50,
		nil,
	)

	if err != nil {
		t.Fatal(err)
	}

	available, err := service.GetAvailableStock(
		context.Background(),
		itemID,
	)

	if err != nil {
		t.Fatal(err)
	}

	if available != 150 {
		t.Fatalf("Expected 150, got %d", available)
	}
}

func TestRemoveStock(t *testing.T) {
	db := helpers.SetupDatabase(t)

	itemID := createTestInventory(t, db)
	service := services.NewStockService(db)

	err := service.RemoveStock(
		context.Background(),
		itemID,
		30,
		nil,
	)

	if err != nil {
		t.Fatal(err)
	}

	available, err := service.GetAvailableStock(
		context.Background(),
		itemID,
	)

	if err != nil {
		t.Fatal(err)
	}

	if available != 70 {
		t.Fatalf("Expected 70, got %d", available)
	}
}

func TestRemoveStockInsufficientQuantity(t *testing.T) {
	db := helpers.SetupDatabase(t)

	itemID := createTestInventory(t, db)
	service := services.NewStockService(db)

	err := service.RemoveStock(
		context.Background(),
		itemID,
		150,
		nil,
	)

	if err != services.ErrInsufficientStock {
		t.Fatalf("Expected ErrInsufficientStock, got: %v", err)
	}
}
