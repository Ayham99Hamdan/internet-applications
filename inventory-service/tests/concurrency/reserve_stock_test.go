package concurrency

import (
	"context"
	"errors"
	"fmt"
	"sync"
	"testing"
	"time"

	"github.com/joho/godotenv"
	"gorm.io/gorm"

	"inventory-service/internal/config"
	"inventory-service/internal/database"
	"inventory-service/internal/models"
	"inventory-service/internal/services"
)

func TestReserveStockConcurrent(t *testing.T) {
	// Load .env from the project root.
	if err := godotenv.Load("../../.env"); err != nil {
		t.Fatalf("Failed to load .env: %v", err)
	}

	cfg, err := config.Load()
	if err != nil {
		t.Fatalf("Failed to load config: %v", err)
	}

	db, err := database.Connect(cfg)
	if err != nil {
		t.Fatalf("Failed to connect to database: %v", err)
	}

	sqlDB, err := db.DB()
	if err != nil {
		t.Fatalf("Failed to get database handle: %v", err)
	}
	t.Cleanup(func() {
		if err := sqlDB.Close(); err != nil {
			t.Errorf("Failed to close database connection: %v", err)
		}
	})

	const (
		productID       = uint64(100)
		inventoryItemID = uint64(23)
		initialQuantity = uint64(1)
		concurrentCalls = 10
	)

	ctx := context.Background()

	// Verify that the inventory item belongs to product 100.
	var inventoryItem models.InventoryItem

	if err := db.WithContext(ctx).
		Where("id = ? AND product_id = ?", inventoryItemID, productID).
		First(&inventoryItem).Error; err != nil {
		t.Fatalf("Inventory item verification failed: %v", err)
	}

	// Read the initial stock balance.
	var initialBalance models.StockBalance

	if err := db.WithContext(ctx).
		Where("inventory_item_id = ?", inventoryItemID).
		First(&initialBalance).Error; err != nil {
		t.Fatalf("Failed to read stock balance: %v", err)
	}

	if initialBalance.QuantityOnHand != initialQuantity ||
		initialBalance.QuantityReserved != 0 {
		t.Fatalf(
			"Unexpected initial balance: on_hand=%d reserved=%d",
			initialBalance.QuantityOnHand,
			initialBalance.QuantityReserved,
		)
	}

	// Generate unique order IDs for this test.
	baseOrderID := uint64(time.Now().UnixNano())

	orderIDs := make([]uint64, concurrentCalls)

	for i := range orderIDs {
		orderIDs[i] = baseOrderID + uint64(i)
	}

	// Cleanup test records after completion.
	t.Cleanup(func() {
		err := db.Transaction(func(tx *gorm.DB) error {
			var reservations []models.StockReservation

			if err := tx.
				Where("order_id IN ?", orderIDs).
				Find(&reservations).Error; err != nil {
				return err
			}

			reservationIDs := make([]uint64, 0, len(reservations))

			for _, reservation := range reservations {
				reservationIDs = append(
					reservationIDs,
					reservation.ID,
				)
			}

			if len(reservationIDs) > 0 {
				if err := tx.
					Where(
						"reference_type = ? AND reference_id IN ?",
						"reservation",
						reservationIDs,
					).
					Delete(&models.StockMovement{}).Error; err != nil {
					return err
				}

				if err := tx.
					Where("reservation_id IN ?", reservationIDs).
					Delete(&models.StockReservationItem{}).Error; err != nil {
					return err
				}

				if err := tx.
					Where("id IN ?", reservationIDs).
					Delete(&models.StockReservation{}).Error; err != nil {
					return err
				}
			}

			return tx.Model(&models.StockBalance{}).
				Where("inventory_item_id = ?", inventoryItemID).
				Update(
					"quantity_reserved",
					initialBalance.QuantityReserved,
				).Error
		})

		if err != nil {
			t.Errorf("Test cleanup failed: %v", err)
		}
	})

	reservationService := services.NewReservationService(db)

	type result struct {
		orderID uint64
		err     error
	}

	results := make(chan result, concurrentCalls)
	start := make(chan struct{})

	var wg sync.WaitGroup

	// Launch all reservation requests concurrently.
	for _, orderID := range orderIDs {
		wg.Add(1)

		go func(orderID uint64) {
			defer wg.Done()

			// Wait until all goroutines are ready.
			<-start

			_, err := reservationService.ReserveStock(
				ctx,
				orderID,
				[]services.ReservationItemInput{
					{
						InventoryItemID: inventoryItemID,
						Quantity:        1,
					},
				},
				nil,
			)

			results <- result{
				orderID: orderID,
				err:     err,
			}
		}(orderID)
	}

	// Release all goroutines simultaneously.
	close(start)

	wg.Wait()
	close(results)

	var (
		successCount      int
		insufficientCount int
	)

	for result := range results {
		if result.err == nil {
			successCount++
			continue
		}

		if errors.Is(result.err, services.ErrInsufficientStock) {
			insufficientCount++
			continue
		}

		t.Errorf(
			"Unexpected error for order %d: %v",
			result.orderID,
			result.err,
		)
	}

	t.Logf("Successful reservations: %d", successCount)
	t.Logf("Insufficient stock errors: %d", insufficientCount)

	// Verify the expected results.
	if successCount != 10 {
		t.Errorf(
			"Expected 10 successful reservations, got %d",
			successCount,
		)
	}

	if insufficientCount != 10 {
		t.Errorf(
			"Expected 10 insufficient stock errors, got %d",
			insufficientCount,
		)
	}

	// Verify the final database balance.
	var finalBalance models.StockBalance

	if err := db.WithContext(ctx).
		Where("inventory_item_id = ?", inventoryItemID).
		First(&finalBalance).Error; err != nil {
		t.Fatalf("Failed to read final balance: %v", err)
	}

	t.Logf(
		"Final balance: on_hand=%d reserved=%d available=%d",
		finalBalance.QuantityOnHand,
		finalBalance.QuantityReserved,
		finalBalance.QuantityOnHand-finalBalance.QuantityReserved,
	)

	if finalBalance.QuantityReserved != 10 {
		t.Errorf(
			"Expected quantity_reserved=10, got %d",
			finalBalance.QuantityReserved,
		)
	}

	if finalBalance.QuantityOnHand != 10 {
		t.Errorf(
			"Expected quantity_on_hand=10, got %d",
			finalBalance.QuantityOnHand,
		)
	}

	if finalBalance.QuantityReserved > finalBalance.QuantityOnHand {
		t.Error("Race condition detected: reserved quantity exceeds on-hand quantity")
	}

	// Verify the number of created reservations.
	var reservationCount int64

	if err := db.Model(&models.StockReservation{}).
		Where("order_id IN ?", orderIDs).
		Count(&reservationCount).Error; err != nil {
		t.Fatalf("Failed to count reservations: %v", err)
	}

	if reservationCount != 10 {
		t.Errorf(
			"Expected 10 reservation records, got %d",
			reservationCount,
		)
	}

	fmt.Println("Concurrent reservation test completed.")
}
