package helpers

import (
	"fmt"
	"os"
	"testing"

	"gorm.io/driver/mysql"
	"gorm.io/gorm"
)

func SetupDatabase(t *testing.T) *gorm.DB {
	t.Helper()

	dbName := os.Getenv("DB_NAME")
	if dbName != "ecommerce_inventory_test" {
		t.Fatal("Tests must use ecommerce_inventory_test database")
	}

	dsn := fmt.Sprintf(
		"%s:%s@tcp(%s:%s)/%s?charset=utf8mb4&parseTime=True&loc=Local",
		os.Getenv("DB_USER"),
		os.Getenv("DB_PASSWORD"),
		os.Getenv("DB_HOST"),
		os.Getenv("DB_PORT"),
		dbName,
	)

	db, err := gorm.Open(mysql.Open(dsn), &gorm.Config{})
	if err != nil {
		t.Fatalf("Database connection failed: %v", err)
	}

	sqlDB, err := db.DB()
	if err != nil {
		t.Fatal(err)
	}

	if err := sqlDB.Ping(); err != nil {
		t.Fatal(err)
	}

	t.Cleanup(func() {
		tables := []string{
			"stock_movements",
			"stock_reservation_items",
			"stock_reservations",
			"stock_balances",
			"inventory_items",
		}

		for _, table := range tables {
			if err := db.Exec("DELETE FROM " + table).Error; err != nil {
				t.Errorf("Failed cleaning table %s: %v", table, err)
			}
		}

		sqlDB.Close()
	})

	return db
}
