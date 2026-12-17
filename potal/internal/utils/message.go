package utils

import (
	"strings"

	"github.com/getsentry/gib-potato/internal/constants"
)

func MessageAmount(text string) int {
	return strings.Count(stripCode(text), ":"+constants.Potato+":")
}

func MessageReceivers(text string) []string {
	return getRecievers(text)
}
