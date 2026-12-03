package integration

import (
	"context"
	"testing"

	"inventory-service/internal/models"
	"inventory-service/internal/services"
	"inventory-service/tests/helpers"
)

func TestCreateInventoryItem(t *testing.T) {
	db := helpers.SetupDatabase(t)

	service := services.NewInventoryService(db)

	item, err := service.CreateInventoryItem(
		context.Background(),
		1001,
		nil,
	)

	if err != nil {
		t.Fatalf("Expected successful creation, got: %v", err)
	}

	if item.ID == 0 {
		t.Fatal("Expected generated inventory item ID")
	}

	var balance models.StockBalance

	err = db.Where("inventory_item_id = ?", item.ID).
		First(&balance).Error

	if err != nil {
		t.Fatalf("Expected stock balance to be created: %v", err)
	}

	if balance.QuantityOnHand != 0 {
		t.Errorf("Expected quantity 0, got %d", balance.QuantityOnHand)
	}
}

func TestCreateDuplicateInventoryItem(t *testing.T) {
	db := helpers.SetupDatabase(t)

	service := services.NewInventoryService(db)

	_, err := service.CreateInventoryItem(
		context.Background(),
		1001,
		nil,
	)

	if err != nil {
		t.Fatal(err)
	}

	_, err = service.CreateInventoryItem(
		context.Background(),
		1001,
		nil,
	)

	if err != services.ErrInventoryItemExists {
		t.Fatalf("Expected ErrInventoryItemExists, got: %v", err)
	}

}
