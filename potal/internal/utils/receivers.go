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

	if len(users) > 0 {
		for _, user := range users {
			// Remove <@...> from the user
			user = strings.Trim(user, "<@>")
			// Onyl store unqiue users
			if _, ok := unique[user]; !ok {
				unique[user] = true
				receivers = append(receivers, user)
			}
		}
	}

	return receivers
}
