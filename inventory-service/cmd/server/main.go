package main

import (
	"log"
	"net"

	"inventory-service/internal/config"
	"inventory-service/internal/database"
	"inventory-service/internal/repositories"
	"inventory-service/internal/services"
	grpcserver "inventory-service/internal/transport/grpc"
)

const grpcAddress = ":50051"

func main() {
	// Load configuration
	cfg, err := config.Load()
	if err != nil {
		log.Fatalf("Configuration error: %v", err)
	}

	// Connect to MySQL
	db, err := database.Connect(cfg)
	if err != nil {
		log.Fatalf("Database connection error: %v", err)
	}

	sqlDB, err := db.DB()
	if err != nil {
		log.Fatalf("Database handle error: %v", err)
	}
	defer sqlDB.Close()

	log.Println("Successfully connected to MySQL!")

	// Initialize repositories
	inventoryItemRepository :=
		repositories.NewInventoryItemRepository(db)

	// Initialize services
	stockService :=
		services.NewStockService(db)

	reservationService :=
		services.NewReservationService(db)

	// Initialize InventoryHandler
	inventoryHandler :=
		grpcserver.NewInventoryHandler(
			stockService,
			reservationService,
			inventoryItemRepository,
		)

	// Initialize gRPC server
	server := grpcserver.NewServer(inventoryHandler)

	// Start listening
	listener, err := net.Listen("tcp", grpcAddress)
	if err != nil {
		log.Fatalf("Failed to listen on %s: %v", grpcAddress, err)
	}

	log.Printf("gRPC server listening on %s", grpcAddress)

	if err := server.Serve(listener); err != nil {
		log.Fatalf("gRPC server error: %v", err)
	}
}
