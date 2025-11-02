using System;
using System.Text.RegularExpressions;
using ipk25chat_client.Commands;

namespace ipk25chat_client.Messages;

// Class responsible for processing messages received from the server.
public class MessageParser
{
    
    public Config Config { get; }

    // ctor
    public MessageParser(Config config)
    {
        Config = config;
    }
    
    // Returns MessageType
    public static MessageType GetMessageType(string message)
    {
        if (string.IsNullOrWhiteSpace(message))
            return MessageType.None;

        if (message.StartsWith("REPLY OK"))
            return MessageType.ReplyPos;
        if (message.StartsWith("REPLY NOK"))
            return MessageType.ReplyNeg;
        if (message.StartsWith("MSG"))
            return MessageType.Msg;
        if (message.StartsWith("ERR"))
            return MessageType.Err;
        if (message.StartsWith("BYE"))
            return MessageType.Bye;
        if(message.StartsWith("AUTH"))
            return MessageType.Auth;
        if (message.StartsWith("JOIN"))
            return MessageType.Join;
            
        return MessageType.None;
    }

    // Processes received messages, compares them with their
    // defined regex representation and returns messages from the server.
    public string Parse(string message)
    {
        string[] units = SplitToUnits(message);

        switch (units[0])
        {
            case "REPLY":
                try
                {
                    string replyRegex = @"^REPLY\s+(OK|NOK)\s+IS\s+(.+)$";
                    Match match = Regex.Match(message, replyRegex, RegexOptions.None);

                    if (!match.Success)
                    {
                        throw new FormatException("Invalid REPLY message format.");
                    }

                    string polarity = match.Groups[1].Value;
                    string content = match.Groups[2].Value;

                    Message finishedReply = new ReplyMessage
                    {
                        Type = MessageType.ReplyPos,
                        IsValid = true,
                        Polarity = polarity,
                        Content = content
                    };

                    switch (polarity)
                    {
                        case "OK":
                            return $"Action Success: {content}";
                        case "NOK":
                            return $"Action Failure: {content}";
                    }
                }
                catch (Exception ex)
                {
                    Console.WriteLine($"ERROR: {ex.Message}");
                    throw;
                }

                break;
            
            case "MSG":
                string msgRegex = @"^MSG\s+FROM\s+([^\s]+)\s+IS\s+(.+)$";
                Match msgMatch = Regex.Match(message, msgRegex, RegexOptions.Singleline);

                if (!msgMatch.Success)
                    throw new FormatException("Invalid MSG message format.");

                string sender = msgMatch.Groups[1].Value;
                string sentContent = msgMatch.Groups[2].Value.TrimEnd('\r', '\n');

                return $"{sender}: {sentContent}";  
        }
        
        return message;
    }

    // Splits a given string into an array of whitespace-divided items, removing empty items.
    private string[] SplitToUnits(string message)
    {
        return message.Split(' ', StringSplitOptions.RemoveEmptyEntries);
    }

    public class MessageChecker
    {
        private readonly string _usernameRegex = @"^[a-zA-Z0-9_-]{1,20}$";
        //private readonly string _channelIdRegex = @"^[a-zA-Z0-9_-]{1,20}$";
        private readonly string _channelIdRegex = @"^[a-zA-Z0-9_.-]{1,20}$"; // temporary for testing
        private readonly string _secretRegex = @"^[a-zA-Z0-9_-]{1,128}$";
        private readonly string _displayNameRegex = @"^[^\s]{1,20}$";
        private readonly string _contentRegex = @"^[\x0A\x20-\x7E]{1,60000}$";
        
        private readonly MessageType _messageType;
        private readonly string _message;

        public MessageChecker(string message)
        {
            _message = message;
            _messageType = MessageParser.GetMessageType(message);
        }
        
        // Calls respective methods for individual message types.
        public bool Check(Config config)
        {
            return _messageType switch
            {
                MessageType.Auth => CheckAuth(config),
                MessageType.Join => CheckJoin(config),
                MessageType.Err => CheckError(config),
                MessageType.Bye => CheckBye(config),
                MessageType.Msg => CheckMsg(),
                MessageType.ReplyPos or MessageType.ReplyNeg => CheckReply(),
                _ => false
            };
        }

        private bool CheckAuth(Config config) =>
            IsMatch(config.Username, _usernameRegex) &&
            IsMatch(config.DisplayName, _displayNameRegex) &&
            IsMatch(config.Secret, _secretRegex);

        private bool CheckJoin(Config config) =>
            IsMatch(config.ChannelId, _channelIdRegex) &&
            IsMatch(config.DisplayName, _displayNameRegex);

        private bool CheckError(Config config) =>
            IsMatch(config.DisplayName, _displayNameRegex);

        private bool CheckBye(Config config) =>
            IsMatch(config.DisplayName, _displayNameRegex);

        private bool CheckMsg()
        {
            // Pattern to extract the content from MSG FROM <displayName> IS <content>
            string msgRegex = @"^MSG\s+FROM\s+([^\s]+)\s+IS\s+(.+)$";
            Match match = Regex.Match(_message, msgRegex, RegexOptions.Singleline);
        
            if (!match.Success)
                return false;
            
            string displayName = match.Groups[1].Value;
            string content = match.Groups[2].Value.TrimEnd('\r', '\n');
        
            return Regex.IsMatch(displayName, _displayNameRegex) && 
                   Regex.IsMatch(content, _contentRegex);
        }

        private bool CheckReply()
        {
            // Use regex to extract content from the REPLY message
            string replyRegex = @"^REPLY\s+(OK|NOK)\s+IS\s+(.+)$";
            Match match = Regex.Match(_message, replyRegex, RegexOptions.None);
        
            if (!match.Success)
                return false;
        
            // Extract and validate the content part
            string content = match.Groups[2].Value;
            return Regex.IsMatch(content, _contentRegex);
        }

        private bool IsMatch(string? input, string pattern) =>
            !string.IsNullOrWhiteSpace(input) && Regex.IsMatch(input ?? String.Empty, pattern);
    }
}