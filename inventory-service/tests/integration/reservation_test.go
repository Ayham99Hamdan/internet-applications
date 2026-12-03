package integration

import (
	"context"
	"testing"
	"time"

	"inventory-service/internal/models"
	"inventory-service/internal/services"
	"inventory-service/tests/helpers"
)

func TestReserveStock(t *testing.T) {
	db := helpers.SetupDatabase(t)

	itemID := createTestInventory(t, db)
	service := services.NewReservationService(db)

	reservation, err := service.ReserveStock(
		context.Background(),
		5001,
		[]services.ReservationItemInput{
			{
				InventoryItemID: itemID,
				Quantity:        30,
			},
		},
		nil,
	)

	if err != nil {
		t.Fatal(err)
	}

	if reservation.Status != models.ReservationStatusReserved {
		t.Fatalf("Unexpected status: %s", reservation.Status)
	}

	stockService := services.NewStockService(db)

	available, err := stockService.GetAvailableStock(
		context.Background(),
		itemID,
	)

	if err != nil {
		t.Fatal(err)
	}

	if available != 70 {
		t.Fatalf("Expected 70 available, got %d", available)
	}
}

func TestConfirmReservation(t *testing.T) {
	db := helpers.SetupDatabase(t)

	itemID := createTestInventory(t, db)
	service := services.NewReservationService(db)

	_, err := service.ReserveStock(
		context.Background(),
		5002,
		[]services.ReservationItemInput{
			{InventoryItemID: itemID, Quantity: 30},
		},
		nil,
	)

	if err != nil {
		t.Fatal(err)
	}

	err = service.ConfirmReservation(
		context.Background(),
		5002,
	)

	if err != nil {
		t.Fatal(err)
	}

	var balance models.StockBalance

	if err := db.Where("inventory_item_id = ?", itemID).
		First(&balance).Error; err != nil {
		t.Fatal(err)
	}

	if balance.QuantityOnHand != 70 ||
		balance.QuantityReserved != 0 {
		t.Fatalf(
			"Unexpected balance: on_hand=%d reserved=%d",
			balance.QuantityOnHand,
			balance.QuantityReserved,
		)
	}
}

func TestExpireReservation(t *testing.T) {
	db := helpers.SetupDatabase(t)

	itemID := createTestInventory(t, db)
	service := services.NewReservationService(db)

	expiresAt := time.Now().Add(-time.Minute)

	_, err := service.ReserveStock(
		context.Background(),
		5003,
		[]services.ReservationItemInput{
			{InventoryItemID: itemID, Quantity: 20},
		},
		&expiresAt,
	)

	if err != nil {
		t.Fatal(err)
	}

	err = service.ExpireReservation(
		context.Background(),
		5003,
	)

	if err != nil {
		t.Fatal(err)
	}

	available, err := services.NewStockService(db).
		GetAvailableStock(context.Background(), itemID)

	if err != nil {
		t.Fatal(err)
	}

	if available != 100 {
		t.Fatalf("Expected 100, got %d", available)
	}
}
