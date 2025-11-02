using ipk25chat_client.Commands;

namespace ipk25chat_client.Messages;

public class MessageBuilder
{
    public CommandParser CommandParser { get; }
    public Config Config { get; }

    public MessageBuilder(CommandParser commandParser, Config config)
    {
        CommandParser = commandParser;
        Config = config;
    }

    public MessageBuilder(Config config)
    {
        CommandParser = null;
        Config = config;
    }

    // Build message based on user-given command.
    public string BuildFromCommand()
    {
        try
        {
            switch (CommandParser.CommandType)
            {
                case CommandType.Auth:
                    return BuildAuth();
                case CommandType.Join:
                    return BuildJoin();
                case CommandType.Msg:
                    return BuildMsg();
                default:
                    throw new ArgumentException($"Unsupported command type: {CommandParser.CommandType}");
            }
        }
        catch (Exception ex)
        {
            // Format error message according to the required format
            Console.WriteLine($"ERROR: {ex.Message}");
            throw; // Re-throw to allow the calling code to handle the exception
        }
    }

    // Logic for building individual message types.
    public string BuildAuth()
    {
        try
        {
            var message = $"AUTH {Config.Username} AS {Config.DisplayName} USING {Config.Secret}\r\n";
            
            var messageChecker = new MessageParser.MessageChecker(message);
            if (!messageChecker.Check(Config)) throw new FormatException("Invalid AUTH message format");

            return message;
        }
        catch (Exception ex)
        {
            Console.WriteLine($"ERROR: {ex.Message}");
            throw;
        }
    }

    public string BuildJoin()
    {
        try
        {
            var message = $"JOIN {Config.ChannelId} AS {Config.DisplayName}\r\n";
            
            var messageChecker = new MessageParser.MessageChecker(message);
            if (!messageChecker.Check(Config)) throw new FormatException("Invalid JOIN message format");

            return message;
        }
        catch (Exception ex)
        {
            Console.WriteLine($"ERROR: {ex.Message}");
            throw;
        }
    }

    public string BuildMsg()
    {
        string? emptyMessage = String.Empty;
        
        try
        {
            if (Config.DisplayName != null && CommandParser.MessageContent != null)
            {
                var message = $"MSG FROM {Config.DisplayName} IS {CommandParser.MessageContent}\r\n";
            
                var messageChecker = new MessageParser.MessageChecker(message);
                if (!messageChecker.Check(Config)) throw new FormatException("Invalid MSG message format");
                
                return message;
            }
        }
        catch (Exception ex)
        {
            Console.WriteLine($"ERROR: {ex.Message}");
            throw;
        }
        
        return emptyMessage;
    }

    public string BuildBye()
    {
        try
        {
            var message = $"BYE FROM {Config.DisplayName}\r\n";

            return message;
        }
        catch (Exception ex)
        {
            Console.WriteLine($"ERROR: {ex.Message}");
            throw;
        }
    }

    public string BuildErr(string errorMessage)
    {
        try
        {
            var message = $"ERR FROM {Config.DisplayName} IS {errorMessage}\r\n";
            
            var messageChecker = new MessageParser.MessageChecker(message);
            if (!messageChecker.Check(Config)) throw new FormatException("Invalid ERR message format");

            return message;
        }
        catch (Exception ex)
        {
            Console.WriteLine($"ERROR: {ex.Message}");
            throw;
        }
    }
}