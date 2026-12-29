package utils

import (
	"regexp"
	"strings"
)

var (
	mentionPattern    = regexp.MustCompile(`<@.*?>`)
	codeBlockPattern  = regexp.MustCompile("(?s)```.*?```")
	inlineCodePattern = regexp.MustCompile("`[^`\n]*`")
)

// stripCode removes code blocks and inline code, whose mentions and emoji are quoted, not given
func stripCode(text string) string {
	text = codeBlockPattern.ReplaceAllString(text, "")
	return inlineCodePattern.ReplaceAllString(text, "")
}

func getRecievers(text string) []string {
	users := mentionPattern.FindAllString(stripCode(text), -1)

	receivers := []string{}
	unique := map[string]bool{}

	for _, user := range users {
		// Remove <@...> from the user
		user = strings.Trim(user, "<@>")
		// Only store unique users
		if !unique[user] {
			unique[user] = true
			receivers = append(receivers, user)
		}
	}

	return receivers
}
