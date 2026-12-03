package grpc

import (
	inventoryv1 "inventory-service/cmd/server/proto/inventory/v1"

	"google.golang.org/grpc"

	"google.golang.org/grpc/reflection"
)

func NewServer(handler *InventoryHandler) *grpc.Server {
	server := grpc.NewServer()

	inventoryv1.RegisterInventoryServiceServer(
		server,
		handler,
	)

	reflection.Register(server)

	return server
}
