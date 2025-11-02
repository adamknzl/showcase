using ipk25chat_client.Messages;

namespace ipk25chat_client.States;

public class StateContext
{
    public StateType CurrentState { get; set; }
    public MessageType InputMessage { get; set; }

    public StateContext(StateType initialState)
    {
        CurrentState = initialState;
        InputMessage = MessageType.None;
    }
}